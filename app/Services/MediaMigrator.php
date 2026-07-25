<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\MediaMigrationItem;
use App\Models\MediaMigrationRun;
use App\Support\ErrorId;
use Illuminate\Support\Facades\Storage;

/**
 * Chunked, resumable media migration between filesystem disks (local → cloud
 * bucket, or bucket → bucket). Everything is ledger-driven: a run enumerates
 * files into media_migration_items once, then step() copies a small batch at a
 * time so it survives shared-hosting timeouts and can resume after a crash
 * (it only ever touches rows that are not yet done).
 *
 * The live `public` disk keeps serving during a migration; cutover only flips
 * FILESYSTEM_DISK after the operator is satisfied, and local files are NOT
 * deleted — rollback is a single config flip back.
 */
class MediaMigrator
{
    /** Max copy attempts before a file is marked permanently failed. */
    private const MAX_ATTEMPTS = 3;

    /** Paths never worth migrating. */
    private const SKIP_PREFIXES = ['__healthcheck'];

    /**
     * Private-media disk pair. A migration run also moves PII (documents,
     * marksheets, …) so cloud storage is fully covered in one pass:
     *  - read from the local private tree (storage/app/private), which is stable
     *    regardless of the PRIVATE_DISK_CLOUD flag, and
     *  - write to the bucket's private/ prefix (cloud_private, presigned-only).
     * Paths are relative and identical on both sides, so after private cutover
     * media_private (now cloud) resolves each document at the same key.
     */
    private const PRIVATE_SOURCE_DISK = 'local';
    private const PRIVATE_DEST_DISK = 'cloud_private';

    /**
     * Create (or resume) a migration run and enumerate the source disk into
     * the item ledger. Returns the run. If a non-terminal run already exists,
     * that one is returned untouched (one active migration at a time).
     */
    public function plan(string $sourceDisk, string $destDisk): MediaMigrationRun
    {
        // One run at a time. Any existing run (mid-flight, completed, or already
        // cut over) is returned as-is so a stray "Plan" click never orphans it —
        // the operator must "Clear run" before a fresh scan can start.
        $existing = MediaMigrationRun::latest('id')->first();
        if ($existing) {
            return $existing;
        }

        $run = MediaMigrationRun::create([
            'source_disk' => $sourceDisk,
            'dest_disk' => $destDisk,
            'state' => 'planning',
            'started_at' => now(),
        ]);

        $totals = ['files' => 0, 'bytes' => 0];
        $buffer = [];

        // 1) Public media: the chosen source disk → the bucket root.
        $this->enumerateInto($run->id, $sourceDisk, 'public', $buffer, $totals);

        // 2) Private media (PII): the local private tree → the bucket's private/
        //    prefix, in the SAME run so the operator moves everything in one pass
        //    (only if the private bucket is configured — same creds as public).
        if ($this->privateCloudConfigured()) {
            $this->enumerateInto($run->id, self::PRIVATE_SOURCE_DISK, 'private', $buffer, $totals);
        }

        if ($buffer) {
            MediaMigrationItem::insert($buffer);
        }

        $run->update([
            'state' => 'ready',
            'total_files' => $totals['files'],
            'total_bytes' => $totals['bytes'],
        ]);

        return $run->fresh();
    }

    /**
     * Enumerate a source disk into the item ledger, tagging each row with its
     * scope (public|private) so step() and cutover() know how to handle it.
     * Flushes to the DB in batches to bound memory. $buffer/$totals are shared
     * across scopes so a single insert cadence spans both.
     *
     * @param array<int, array<string, mixed>> $buffer
     * @param array{files:int, bytes:int}       $totals
     */
    private function enumerateInto(int $runId, string $diskName, string $scope, array &$buffer, array &$totals): void
    {
        $disk = Storage::disk($diskName);

        foreach ($disk->allFiles() as $path) {
            if ($this->shouldSkip($path)) {
                continue;
            }

            $size = 0;
            try {
                $size = (int) $disk->size($path);
            } catch (\Throwable $e) {
                // Unreadable size — still queue it; the copy will surface the error.
            }

            $buffer[] = [
                'run_id' => $runId,
                'scope' => $scope,
                'path' => $path,
                'size' => $size,
                'status' => 'pending',
                'attempts' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $totals['files']++;
            $totals['bytes'] += $size;

            if (count($buffer) >= 500) {
                MediaMigrationItem::insert($buffer);
                $buffer = [];
            }
        }
    }

    /** The bucket's private prefix is reachable (same creds as the public one). */
    private function privateCloudConfigured(): bool
    {
        return (bool) config('filesystems.disks.' . self::PRIVATE_DEST_DISK . '.bucket');
    }

    /**
     * The [source, destination] disks for a single item, by scope. Private
     * items always move local private tree → cloud private prefix; public
     * items follow the run's chosen disks.
     *
     * @return array{0: \Illuminate\Contracts\Filesystem\Filesystem, 1: \Illuminate\Contracts\Filesystem\Filesystem}
     */
    private function disksForItem(MediaMigrationRun $run, MediaMigrationItem $item): array
    {
        if (($item->scope ?? 'public') === 'private') {
            return [Storage::disk(self::PRIVATE_SOURCE_DISK), Storage::disk(self::PRIVATE_DEST_DISK)];
        }

        return [Storage::disk($run->source_disk), Storage::disk($run->dest_disk)];
    }

    /**
     * Compare source (local) and destination (cloud) disks and build a
     * reconcile run: files missing on the cloud (copy_up), files present only
     * on the cloud (restore_down — disaster recovery), and size conflicts that
     * need an operator decision. Files identical on both sides are ignored.
     */
    public function reconcile(string $sourceDisk, string $destDisk): MediaMigrationRun
    {
        $existing = MediaMigrationRun::latest('id')->first();
        if ($existing) {
            return $existing;
        }

        $run = MediaMigrationRun::create([
            'source_disk' => $sourceDisk,
            'dest_disk' => $destDisk,
            'mode' => 'reconcile',
            'state' => 'planning',
            'started_at' => now(),
        ]);

        $srcMap = $this->fileSizeMap($sourceDisk);
        $dstMap = $this->fileSizeMap($destDisk);

        $buffer = [];
        $actionableFiles = 0;
        $actionableBytes = 0;

        foreach ($srcMap as $path => $srcSize) {
            if (!array_key_exists($path, $dstMap)) {
                // Only on local → push up to cloud.
                $buffer[] = $this->reconcileRow($run->id, $path, 'copy_up', $srcSize, null, 'pending');
                $actionableFiles++;
                $actionableBytes += $srcSize;
            } elseif ($dstMap[$path] !== $srcSize && $srcSize > 0 && $dstMap[$path] > 0) {
                // On both but sizes differ → conflict, await decision.
                $buffer[] = $this->reconcileRow($run->id, $path, 'conflict', $srcSize, $dstMap[$path], 'conflict');
            }
            unset($dstMap[$path]);
        }

        // Anything left in dstMap is only on the cloud → restore down to local.
        foreach ($dstMap as $path => $dstSize) {
            $buffer[] = $this->reconcileRow($run->id, $path, 'restore_down', $dstSize, null, 'pending');
            $actionableFiles++;
            $actionableBytes += $dstSize;

            if (count($buffer) >= 500) {
                MediaMigrationItem::insert($buffer);
                $buffer = [];
            }
        }

        if ($buffer) {
            MediaMigrationItem::insert($buffer);
        }

        $run->update([
            'state' => 'ready',
            'total_files' => $actionableFiles,
            'total_bytes' => $actionableBytes,
        ]);

        return $run->fresh();
    }

    /**
     * Counts for the reconcile summary table.
     *
     * @return array<string, mixed>
     */
    public function reconcileSummary(MediaMigrationRun $run): array
    {
        $rows = MediaMigrationItem::where('run_id', $run->id)
            ->selectRaw('action, status, COUNT(*) as c, COALESCE(SUM(size),0) as b')
            ->groupBy('action', 'status')
            ->get();

        $bucket = fn (string $action) => [
            'files' => (int) $rows->where('action', $action)->sum('c'),
            'bytes' => (int) $rows->where('action', $action)->sum('b'),
        ];

        return [
            'copy_up' => $bucket('copy_up'),
            'restore_down' => $bucket('restore_down'),
            'conflict' => [
                'files' => (int) $rows->where('action', 'conflict')->where('status', 'conflict')->sum('c'),
                'bytes' => (int) $rows->where('action', 'conflict')->where('status', 'conflict')->sum('b'),
            ],
        ];
    }

    /**
     * Resolve all outstanding size conflicts with a single policy:
     *  - 'source' : local wins → overwrite cloud (copy_up)
     *  - 'dest'   : cloud wins → overwrite local (restore_down)
     *  - 'skip'   : leave both untouched (mark done, ignored)
     *
     * @return array{success: bool, message: string}
     */
    public function resolveConflicts(MediaMigrationRun $run, string $policy): array
    {
        $conflicts = MediaMigrationItem::where('run_id', $run->id)
            ->where('action', 'conflict')->where('status', 'conflict');

        if ($policy === 'skip') {
            $conflicts->update(['status' => 'done']);
            return ['success' => true, 'message' => 'Conflicts skipped — no files changed.'];
        }

        if (!in_array($policy, ['source', 'dest'], true)) {
            return ['success' => false, 'message' => 'Unknown conflict policy.'];
        }

        // Move newly-actionable conflict bytes into the run totals so progress
        // still reaches 100%.
        $addFiles = (clone $conflicts)->count();
        $addBytes = (int) (clone $conflicts)->sum('size');

        $conflicts->update([
            'action' => $policy === 'source' ? 'copy_up' : 'restore_down',
            'status' => 'pending',
        ]);

        $run->increment('total_files', $addFiles);
        $run->increment('total_bytes', $addBytes);
        if (in_array($run->state, ['completed'], true)) {
            $run->update(['state' => 'ready', 'finished_at' => null]);
        }

        return [
            'success' => true,
            'message' => $addFiles . ' conflict(s) queued (' . ($policy === 'source' ? 'local wins' : 'cloud wins') . '). Click Apply to process.',
        ];
    }

    /**
     * Build a path → size map for a whole disk.
     *
     * @return array<string, int>
     */
    private function fileSizeMap(string $disk): array
    {
        $fs = Storage::disk($disk);
        $map = [];
        foreach ($fs->allFiles() as $path) {
            if ($this->shouldSkip($path)) {
                continue;
            }
            try {
                $map[$path] = (int) $fs->size($path);
            } catch (\Throwable $e) {
                $map[$path] = 0;
            }
        }

        return $map;
    }

    /**
     * @return array<string, mixed>
     */
    private function reconcileRow(int $runId, string $path, string $action, int $size, ?int $destSize, string $status): array
    {
        return [
            'run_id' => $runId,
            'path' => $path,
            'action' => $action,
            'size' => $size,
            'dest_size' => $destSize,
            'status' => $status,
            'attempts' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * Copy the next batch of pending files. Called repeatedly (JS-polled) so
     * no queue worker is required — matches the SystemUpdateController pattern.
     *
     * @return array<string, mixed> progress snapshot
     */
    public function step(MediaMigrationRun $run, int $limit = 25): array
    {
        if (in_array($run->state, ['completed', 'cutover', 'rolled_back'], true)) {
            return $this->status($run);
        }

        $run->update(['state' => 'running']);

        $items = MediaMigrationItem::where('run_id', $run->id)
            ->where('status', 'pending')
            ->where('attempts', '<', self::MAX_ATTEMPTS)
            ->orderBy('id')
            ->limit($limit)
            ->get();

        foreach ($items as $item) {
            // Disks depend on the item's scope (public → bucket root, private →
            // bucket private/ prefix).
            [$source, $dest] = $this->disksForItem($run, $item);

            // restore_down copies bucket → local; everything else source → dest.
            if ($item->action === 'restore_down') {
                $this->copyOne($dest, $source, $run, $item);
            } else {
                $this->copyOne($source, $dest, $run, $item);
            }
        }

        $run->refresh();
        if ($run->isFinishedCopying()) {
            $run->update([
                'state' => 'completed',
                'finished_at' => now(),
            ]);
        }

        return $this->status($run->fresh());
    }

    /**
     * Stream-copy a single file and verify the destination size matches.
     */
    private function copyOne($source, $dest, MediaMigrationRun $run, MediaMigrationItem $item): void
    {
        try {
            // Expected size is the size on the side we READ from — correct for
            // both copy_up (read local) and restore_down (read cloud), and
            // independent of whatever size was recorded at plan time.
            $expected = (int) $source->size($item->path);

            $stream = $source->readStream($item->path);
            if ($stream === null) {
                throw new \RuntimeException('Source file could not be opened.');
            }

            $dest->writeStream($item->path, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }

            // Verify by size — a cheap integrity check that catches truncated
            // writes without re-downloading the whole object for a checksum.
            $destSize = (int) $dest->size($item->path);
            if ($expected > 0 && $destSize !== $expected) {
                throw new \RuntimeException("Size mismatch after copy (source {$expected}, dest {$destSize}).");
            }

            $item->update(['status' => 'done', 'error' => null]);
            $run->increment('done_files');
            $run->increment('done_bytes', $expected);
        } catch (\Throwable $e) {
            $attempts = $item->attempts + 1;
            $failedNow = $attempts >= self::MAX_ATTEMPTS;
            $errorId = ErrorId::report("migrating file {$item->path}", $e);

            $item->update([
                'attempts' => $attempts,
                'status' => $failedNow ? 'failed' : 'pending',
                'error' => 'ERR-' . $errorId . ': ' . mb_substr($e->getMessage(), 0, 300),
            ]);

            if ($failedNow) {
                $run->increment('failed_files');
            }
        }
    }

    /**
     * Point the live media disk at the destination. Only allowed once every
     * file is done with zero failures — a partial cutover would 404 media.
     * Local files are left in place so rollback() is a pure config flip.
     *
     * @return array{success: bool, message: string}
     */
    public function cutover(MediaMigrationRun $run): array
    {
        if ($run->mode === 'reconcile') {
            return ['success' => false, 'message' => 'Cutover does not apply to a Compare & Restore run.'];
        }

        if ($run->done_files === 0 || $run->failed_files > 0 || !$run->isFinishedCopying()) {
            return [
                'success' => false,
                'message' => 'Cutover blocked: every file must be copied with zero failures first.',
            ];
        }

        // A run can carry both scopes; flip each disk that actually has files.
        $hasPublic = MediaMigrationItem::where('run_id', $run->id)->where('scope', 'public')->exists();
        $hasPrivate = MediaMigrationItem::where('run_id', $run->id)->where('scope', 'private')->exists();

        $pairs = [];

        if ($hasPublic) {
            // A public base URL is mandatory — without it, public media links
            // resolve to the private S3 API host and 403 for end users.
            if (!config('filesystems.disks.public_cloud.url')) {
                return [
                    'success' => false,
                    'message' => 'Set a Public Base URL (CDN) for the bucket in the Cloud Storage tab before cutover, otherwise images will 403.',
                ];
            }
            // Flip the PUBLIC disk to cloud. The whole app uses disk('public') /
            // Media::url(), so this single switch moves public media to the bucket.
            $pairs['PUBLIC_DISK_CLOUD'] = 'true';
        }

        if ($hasPrivate) {
            // Flip the PRIVATE disk to the bucket's private/ prefix. No public
            // URL needed — private files are served by presigned temporaryUrl().
            $pairs['PRIVATE_DISK_CLOUD'] = 'true';
        }

        if (empty($pairs)) {
            return ['success' => false, 'message' => 'Nothing to cut over.'];
        }

        if (!EnvWriter::set($pairs)) {
            return ['success' => false, 'message' => 'Could not write the cutover flags to .env.'];
        }
        $this->clearConfig();

        $moved = array_values(array_filter([
            $hasPublic ? 'public media' : null,
            $hasPrivate ? 'private documents' : null,
        ]));
        $movedLabel = implode(' + ', $moved);

        $run->update(['state' => 'cutover', 'note' => 'Cut over (' . $movedLabel . ') to cloud at ' . now()]);

        return [
            'success' => true,
            'message' => 'Live media (' . $movedLabel . ') now served from the cloud bucket. Local files were kept — verify the site, then free local space when ready. Use Rollback to revert instantly.',
        ];
    }

    /**
     * Flip the live media disk back to the source. Local files were never
     * deleted, so this is an instant, safe recovery.
     *
     * @return array{success: bool, message: string}
     */
    public function rollback(MediaMigrationRun $run): array
    {
        // Flip both disks back to local. Setting a flag that was never true is a
        // harmless no-op, so this safely reverts a public-only, private-only, or
        // combined cutover.
        if (!EnvWriter::set(['PUBLIC_DISK_CLOUD' => 'false', 'PRIVATE_DISK_CLOUD' => 'false'])) {
            return ['success' => false, 'message' => 'Could not write the cutover flags to .env.'];
        }
        $this->clearConfig();

        $run->update(['state' => 'rolled_back', 'note' => 'Rolled back to local at ' . now()]);

        return ['success' => true, 'message' => 'Rolled back — media is served locally again. Local files were untouched.'];
    }

    /**
     * @return array<string, mixed>
     */
    public function status(MediaMigrationRun $run): array
    {
        return [
            'success' => true,
            'run_id' => $run->id,
            'mode' => $run->mode,
            'state' => $run->state,
            'source_disk' => $run->source_disk,
            'dest_disk' => $run->dest_disk,
            'total_files' => $run->total_files,
            'done_files' => $run->done_files,
            'failed_files' => $run->failed_files,
            'total_bytes' => $run->total_bytes,
            'done_bytes' => $run->done_bytes,
            'percent' => $run->progressPercent(),
            'finished_copying' => $run->isFinishedCopying(),
            'can_cutover' => $run->mode !== 'reconcile'
                && $run->isFinishedCopying() && $run->failed_files === 0 && $run->done_files > 0,
        ];
    }

    private function shouldSkip(string $path): bool
    {
        foreach (self::SKIP_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function clearConfig(): void
    {
        try {
            \Illuminate\Support\Facades\Artisan::call('config:clear');
        } catch (\Throwable $e) {
            ErrorId::report('config:clear after migration disk switch', $e);
        }
    }
}

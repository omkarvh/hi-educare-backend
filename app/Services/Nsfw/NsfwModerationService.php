<?php

declare(strict_types=1);

namespace App\Services\Nsfw;

use App\Models\NsfwScan;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The engine-agnostic brain of the NSFW module.
 *
 * Discovery, verdict recording, quarantine/restore/delete and stats live here so
 * every scan engine (browser / Node / headless-Chrome) and both panels
 * (superadmin / school) share one implementation.
 */
class NsfwModerationService
{
    /** Global on/off — mirrors the face_login_enabled setting pattern. */
    public function isEnabled(): bool
    {
        return Setting::where('key', 'nsfw_enabled')->value('value') === '1';
    }

    public function threshold(): float
    {
        return (float) config('nsfw.threshold', 0.70);
    }

    // ── Discovery (disk sweep) ────────────────────────────────────────────────

    /**
     * Walk the watched public-disk paths and enqueue any image not already in the
     * ledger. No upload form is touched — new files are found on disk. Returns the
     * number of newly enqueued images.
     */
    public function sweep(?int $limit = null): int
    {
        $limit    ??= (int) config('nsfw.batch_size', 200);
        $exts       = array_map('strtolower', (array) config('nsfw.extensions', []));
        $watch      = (array) config('nsfw.watch_paths', []);
        $disk       = Storage::disk('public');
        $whitelist  = DB::table('nsfw_whitelist_hashes')->pluck('sha256')->flip();

        $added = 0;

        foreach ($watch as $dir) {
            if ($added >= $limit) {
                break;
            }

            try {
                $files = $disk->allFiles($dir);
            } catch (\Throwable $e) {
                continue; // directory may not exist on this install
            }

            foreach ($files as $path) {
                if ($added >= $limit) {
                    break;
                }

                $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                if (!in_array($ext, $exts, true)) {
                    continue;
                }

                // Already known? Skip — this is the "new uploads only" guarantee.
                if (NsfwScan::where('disk', 'public')->where('path', $path)->exists()) {
                    continue;
                }

                $sha = null;
                try {
                    $sha = hash('sha256', (string) $disk->get($path));
                } catch (\Throwable $e) {
                    // unreadable file — still enqueue so it surfaces as an error later
                }

                // Previously confirmed clean by a human → record as clean, don't re-flag.
                $preCleared = $sha !== null && $whitelist->has($sha);

                NsfwScan::create([
                    'school_id'  => $this->schoolIdFromPath($path),
                    'disk'       => 'public',
                    'path'       => $path,
                    'sha256'     => $sha,
                    'source_key' => explode('/', $path, 2)[0] ?? null,
                    'status'     => $preCleared ? 'clean' : 'pending',
                    'scanned_at' => $preCleared ? now() : null,
                ]);

                $added++;
            }
        }

        if ($added > 0) {
            Log::info('NSFW: sweep enqueued images', ['added' => $added]);
        }

        return $added;
    }

    // ── Verdict (called by any engine) ────────────────────────────────────────

    /**
     * Record a scan verdict and act on it. Auto-quarantines when unsafe and the
     * policy says so. Idempotent-ish: a pending row becomes clean/flagged.
     *
     * @param array<string,float> $labels per-class scores from the engine
     */
    public function recordVerdict(NsfwScan $scan, float $unsafeScore, array $labels, string $engine): NsfwScan
    {
        $scan->unsafe_score = round($unsafeScore, 4);
        $scan->labels       = $labels;
        $scan->engine       = $engine;
        $scan->scanned_at   = now();

        if ($unsafeScore >= $this->threshold()) {
            $scan->status = 'flagged';
            $scan->save();

            if (config('nsfw.action_on_flag', 'quarantine') === 'quarantine') {
                $this->quarantine($scan);
            }
        } else {
            $scan->status = 'clean';
            $scan->save();
        }

        return $scan->refresh();
    }

    public function markError(NsfwScan $scan, string $message, string $engine = 'browser'): void
    {
        $scan->update([
            'status'     => 'error',
            'error'      => Str::limit($message, 1000),
            'engine'     => $engine,
            'scanned_at' => now(),
        ]);
    }

    // ── Quarantine / restore / delete ─────────────────────────────────────────

    /**
     * Move a flagged file OFF the public disk into the private quarantine area so
     * it is instantly not publicly reachable. The original public path is kept on
     * the row so a false-positive can be restored to exactly where it was.
     */
    public function quarantine(NsfwScan $scan): bool
    {
        if ($scan->status === 'quarantined') {
            return true;
        }

        try {
            $public = Storage::disk('public');
            if (!$public->exists($scan->path)) {
                // File already gone — record the state, nothing to move.
                $scan->update(['status' => 'quarantined']);
                return true;
            }

            $bytes = $public->get($scan->path);
            $ext   = pathinfo($scan->path, PATHINFO_EXTENSION);
            $qPath = trim((string) config('nsfw.quarantine_dir', 'nsfw-quarantine'), '/')
                . '/' . $scan->id . '_' . Str::random(24) . ($ext ? '.' . $ext : '');

            Storage::disk(config('nsfw.quarantine_disk', 'media_private'))->put($qPath, $bytes);
            $public->delete($scan->path);

            $scan->update(['status' => 'quarantined', 'quarantine_path' => $qPath]);

            Log::warning('NSFW: image quarantined', [
                'scan_id' => $scan->id, 'path' => $scan->path, 'score' => $scan->unsafe_score,
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::error('NSFW: quarantine failed', ['scan_id' => $scan->id, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Restore a quarantined file back to its original public location and mark it
     * clean. Whitelists the content hash so it is never re-flagged by a sweep.
     */
    public function restore(NsfwScan $scan, ?int $userId = null): bool
    {
        try {
            if ($scan->quarantine_path) {
                $qDisk = Storage::disk(config('nsfw.quarantine_disk', 'media_private'));
                if ($qDisk->exists($scan->quarantine_path)) {
                    Storage::disk('public')->put($scan->path, $qDisk->get($scan->quarantine_path));
                    $qDisk->delete($scan->quarantine_path);
                }
            }

            if ($scan->sha256) {
                DB::table('nsfw_whitelist_hashes')->updateOrInsert(
                    ['sha256' => $scan->sha256],
                    ['whitelisted_by' => $userId, 'note' => 'restored false-positive', 'updated_at' => now(), 'created_at' => now()]
                );
            }

            $scan->update([
                'status'          => 'clean',
                'quarantine_path' => null,
                'reviewed_by'     => $userId,
                'reviewed_at'     => now(),
                'review_action'   => 'restored',
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::error('NSFW: restore failed', ['scan_id' => $scan->id, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Permanently delete the offending image (from quarantine or, if never moved,
     * from the public disk) and mark the row deleted.
     */
    public function deleteImage(NsfwScan $scan, ?int $userId = null): bool
    {
        try {
            if ($scan->quarantine_path) {
                Storage::disk(config('nsfw.quarantine_disk', 'media_private'))->delete($scan->quarantine_path);
            } else {
                Storage::disk('public')->delete($scan->path);
            }

            $scan->update([
                'status'          => 'flagged',
                'quarantine_path' => null,
                'reviewed_by'     => $userId,
                'reviewed_at'     => now(),
                'review_action'   => 'deleted',
            ]);

            Log::warning('NSFW: image deleted by reviewer', ['scan_id' => $scan->id, 'by' => $userId]);
            return true;
        } catch (\Throwable $e) {
            Log::error('NSFW: delete failed', ['scan_id' => $scan->id, 'error' => $e->getMessage()]);
            return false;
        }
    }

    // ── Stats ─────────────────────────────────────────────────────────────────

    /** @return array<string,int> */
    public function stats(?int $schoolId = null): array
    {
        $base = NsfwScan::query();
        if ($schoolId !== null) {
            $base->where('school_id', $schoolId);
        }

        return [
            'total'       => (clone $base)->count(),
            'pending'     => (clone $base)->where('status', 'pending')->count(),
            'clean'       => (clone $base)->where('status', 'clean')->count(),
            'flagged'     => (clone $base)->where('status', 'flagged')->count(),
            'quarantined' => (clone $base)->where('status', 'quarantined')->count(),
            'error'       => (clone $base)->where('status', 'error')->count(),
        ];
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Best-effort school id from a stored path (many folders embed it, e.g.
     * "…/{schoolId}/…"). Null when it can't be inferred — fine for Phase 1.
     */
    private function schoolIdFromPath(string $path): ?int
    {
        foreach (explode('/', $path) as $seg) {
            if (ctype_digit($seg)) {
                return (int) $seg;
            }
        }
        return null;
    }
}

<?php

namespace App\Services\Backup;

use App\Models\School;
use App\Models\SchoolBackupDestination;
use App\Services\TelegramService;
use App\Support\ErrorId;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Replicates a freshly-created school backup to each of the school's own off-site
 * destinations (Cloudflare R2 / Backblaze B2 / Telegram).
 *
 * @see docs/per-school-offsite-backup-plan.md (Phase 2)
 *
 * Design invariants:
 *  - NEVER throws to the caller. The local backup and every OTHER destination must
 *    survive one destination's failure, so each push is isolated in its own try/catch.
 *  - S3 (R2/B2) receives the FULL bundle (the restorable vault).
 *  - Telegram receives the DB-ONLY dump (database.sql extracted from the zip and
 *    gzipped) because the bot API caps uploads at 50 MB; if even that is too big we
 *    send an alert instead of the file.
 */
class OffsiteBackupService
{
    public function __construct(private TelegramService $telegram)
    {
    }

    /**
     * Push a backup zip to every enabled destination for a school.
     *
     * @return array<int, array{destination_id:int, driver:string, label:string, status:string, message:?string, bytes:?int}>
     */
    public function pushForSchool(School $school, string $localZipPath): array
    {
        // No Auth in the console context, so SchoolScope is a no-op; the explicit
        // school_id filter is what actually scopes this.
        $destinations = SchoolBackupDestination::query()
            ->where('school_id', $school->id)
            ->where('enabled', true)
            ->get();

        $results = [];
        foreach ($destinations as $dest) {
            $results[] = $this->pushOne($dest, $school, $localZipPath);
        }

        return $results;
    }

    /**
     * Push to a single destination. Isolated so a failure is recorded, not thrown.
     */
    public function pushOne(SchoolBackupDestination $dest, School $school, string $localZipPath): array
    {
        try {
            if (! is_file($localZipPath)) {
                return $this->record($dest, 'failed', 'Local backup file was not found for upload.');
            }

            if ($dest->isS3()) {
                return $this->pushS3($dest, $localZipPath);
            }

            if ($dest->isTelegram()) {
                return $this->pushTelegram($dest, $school, $localZipPath);
            }

            return $this->record($dest, 'failed', "Unsupported backup destination driver [{$dest->driver}].");
        } catch (\Throwable $e) {
            $id = ErrorId::report("Off-site backup push ({$dest->driver}) for school #{$school->id}", $e);
            return $this->record($dest, 'failed', "Upload failed. Error ID: ERR-{$id} — share this with support.");
        }
    }

    // ---------------------------------------------------------------------
    // S3-compatible (Cloudflare R2 / Backblaze B2)
    // ---------------------------------------------------------------------

    private function pushS3(SchoolBackupDestination $dest, string $localZipPath): array
    {
        $disk       = $dest->buildDisk();
        $remotePath = $dest->remotePath(basename($localZipPath));
        $localSize  = filesize($localZipPath) ?: 0;

        $stream = fopen($localZipPath, 'r');
        $disk->writeStream($remotePath, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }

        // Verify the object actually landed at the expected size before we trust it.
        $remoteSize = $disk->size($remotePath);
        if ($remoteSize !== $localSize) {
            return $this->record($dest, 'failed',
                "Upload verification failed: local {$localSize} bytes vs remote {$remoteSize} bytes.");
        }

        $this->applyRemoteRetention($dest, $disk);

        return $this->record($dest, 'success', null, $localSize);
    }

    /**
     * Keep only the newest N backups in the bucket. Best-effort: a delete failure
     * on a stale file must never fail an otherwise-successful upload.
     */
    private function applyRemoteRetention(SchoolBackupDestination $dest, Filesystem $disk): void
    {
        $keep   = max(1, (int) $dest->retention_keep);
        $prefix = rtrim($dest->remotePrefix(), '/');

        $backups = collect($disk->files($prefix))
            // Backup filenames carry a sortable timestamp (backup-Y-m-d-H-i-s.zip),
            // so a lexical descending sort is newest-first.
            ->filter(fn ($p) => str_ends_with($p, '.zip') && str_starts_with(basename($p), 'backup-'))
            ->sortDesc()
            ->values();

        foreach ($backups->slice($keep) as $old) {
            try {
                $disk->delete($old);
            } catch (\Throwable $e) {
                // ignore — retention is opportunistic
            }
        }
    }

    // ---------------------------------------------------------------------
    // Telegram (DB-only, 50 MB cap)
    // ---------------------------------------------------------------------

    private function pushTelegram(SchoolBackupDestination $dest, School $school, string $localZipPath): array
    {
        $cfg    = $dest->config ?? [];
        $token  = $cfg['bot_token'] ?? '';
        $chatId = $cfg['chat_id'] ?? '';

        if ($token === '' || $chatId === '') {
            return $this->record($dest, 'failed', 'Telegram bot token or chat ID is not configured.');
        }

        // Telegram gets only the database (the crucial, irreplaceable data) — the full
        // bundle is bulky because of media/files, and the bot API cap is 50 MB.
        $gzPath = $this->extractDbGzip($localZipPath, $school);
        if ($gzPath === null) {
            return $this->record($dest, 'failed', 'Could not extract the database from the backup for Telegram.');
        }

        try {
            $size = filesize($gzPath) ?: 0;

            if ($size > SchoolBackupDestination::TELEGRAM_MAX_BYTES) {
                $mb = round($size / 1024 / 1024, 1);
                // Over the hard limit: do NOT attempt to send the file — alert instead.
                $this->telegram->sendMessage($token, $chatId, $this->overLimitMessage($school, $mb));

                return $this->record($dest, 'skipped',
                    "Database dump is {$mb} MB, above Telegram's 50 MB limit. Sent an alert to the chat instead — "
                    . 'connect Cloudflare R2 or Backblaze B2 for this school.');
            }

            $ok = $this->telegram->sendDocument($token, $chatId, $gzPath, $this->successCaption($school, $size));

            return $ok
                ? $this->record($dest, 'success', null, $size)
                : $this->record($dest, 'failed', 'Telegram rejected the upload — verify the bot token and chat ID.');
        } finally {
            if (is_file($gzPath)) {
                @unlink($gzPath);
            }
        }
    }

    /**
     * Extract database.sql from the backup zip and stream it into a gzip temp file.
     * Streamed (not loaded into memory) so large dumps stay safe.
     */
    private function extractDbGzip(string $localZipPath, School $school): ?string
    {
        $zip = new ZipArchive();
        if ($zip->open($localZipPath) !== true) {
            return null;
        }

        $in = $zip->getStream('database.sql');
        if (! $in) {
            $zip->close();
            return null;
        }

        // Clean, identifiable name — this becomes the document's filename in Telegram.
        // Kept unique per school + timestamp; deleted right after sending.
        $slug   = Str::slug($school->name) ?: ('school-' . $school->id);
        $gzPath = storage_path('app/backups/' . $slug . '-db-' . now()->format('Y-m-d-His') . '.sql.gz');
        File::ensureDirectoryExists(dirname($gzPath));

        $gz = gzopen($gzPath, 'wb9');
        if (! $gz) {
            fclose($in);
            $zip->close();
            return null;
        }

        while (! feof($in)) {
            $chunk = fread($in, 8192);
            if ($chunk === false) {
                break;
            }
            gzwrite($gz, $chunk);
        }

        gzclose($gz);
        fclose($in);
        $zip->close();

        return $gzPath;
    }

    private function successCaption(School $school, int $bytes): string
    {
        $mb = round($bytes / 1024 / 1024, 2);

        return "✅ <b>{$school->name}</b> database backup\n"
            . now()->format('d M Y, H:i') . " · {$mb} MB (database only)";
    }

    private function overLimitMessage(School $school, float $mb): string
    {
        return "⚠️ <b>{$school->name}</b> — off-site backup to Telegram was skipped.\n\n"
            . "The database backup is <b>{$mb} MB</b>, which is over Telegram's 50 MB bot limit.\n\n"
            . 'Connect <b>Cloudflare R2</b> or <b>Backblaze B2</b> under Backup Management → Off-site Copies '
            . 'for reliable off-site backup of larger data, or contact your platform administrator.';
    }

    // ---------------------------------------------------------------------
    // Result recording
    // ---------------------------------------------------------------------

    /**
     * Persist the outcome on the destination and return a structured result row.
     * forceFill bypasses no guards here (model is $guarded = []), it just keeps the
     * update explicit to these status columns.
     */
    private function record(SchoolBackupDestination $dest, string $status, ?string $message = null, ?int $bytes = null): array
    {
        if ($status === 'success') {
            $dest->forceFill([
                'last_success_at' => now(),
                'last_error'      => null,
                'last_error_at'   => null,
            ])->save();
        } else {
            // 'failed' and 'skipped' both surface as a visible last_error so the UI
            // status chip shows what went wrong; 'skipped' is a soft (over-limit) case.
            $dest->forceFill([
                'last_error'    => $message,
                'last_error_at' => now(),
            ])->save();
        }

        return [
            'destination_id' => $dest->id,
            'driver'         => $dest->driver,
            'label'          => $dest->label,
            'status'         => $status,
            'message'        => $message,
            'bytes'          => $bytes,
        ];
    }
}

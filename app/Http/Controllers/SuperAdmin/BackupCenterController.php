<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Backup\DatabaseDumpService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Backup Center — full-system database backups for the whole platform
 * (every school + all global tables), powered by DatabaseDumpService.
 *
 * Distinct from the per-school tenant export (school:backup): these dumps
 * are complete disaster-recovery snapshots of the entire database.
 */
class BackupCenterController extends Controller
{
    /** Directory (under storage/app) where system dumps live. */
    private const BACKUP_DIR = 'app/backups/system';

    /** Setting keys for the backup schedule. */
    public const SETTING_ENABLED   = 'sysbackup_enabled';
    public const SETTING_FREQUENCY = 'sysbackup_frequency'; // daily | weekly
    public const SETTING_TIME      = 'sysbackup_time';      // HH:MM
    public const SETTING_DAY       = 'sysbackup_day';       // 0 (Sun) – 6 (Sat), weekly only
    public const SETTING_KEEP_DAYS = 'sysbackup_keep_days';

    // =========================================================================
    //  GET /backup-center — the page
    // =========================================================================

    public function index(DatabaseDumpService $dumper): View
    {
        $dir = storage_path(self::BACKUP_DIR);
        $backups = [];

        if (File::isDirectory($dir)) {
            foreach (File::files($dir) as $file) {
                if (!preg_match('/\.(sql(\.gz)?|zip)$/', $file->getFilename())) {
                    continue;
                }
                $backups[] = [
                    'filename' => $file->getFilename(),
                    'type'     => str_ends_with($file->getFilename(), '.zip') ? 'files' : 'database',
                    'size_mb'  => round($file->getSize() / 1024 / 1024, 2),
                    'mtime'    => $file->getMTime(),
                ];
            }
            usort($backups, fn ($a, $b) => $b['mtime'] <=> $a['mtime']);
        }

        $dbSizeMb = 0.0;
        try {
            $dbSizeMb = round($dumper->estimatedDatabaseBytes() / 1024 / 1024, 1);
        } catch (\Throwable) {
            // Size display is cosmetic — never block the page on it.
        }

        return view('superadmin.backup-center', [
            'backups'   => $backups,
            'dbSizeMb'  => $dbSizeMb,
            'diskFreeMb' => round(((float) (disk_free_space(storage_path()) ?: 0)) / 1024 / 1024),
            'schedule'  => $this->scheduleSettings(),
            'demoMode'  => (bool) config('app.demo_mode'),
            'mediaOnCloud' => config('filesystems.disks.public.driver') === 's3'
                || config('filesystems.disks.media_private.driver') === 's3',
        ]);
    }

    // =========================================================================
    //  POST /backup-center/create — take a full backup now (synchronous)
    // =========================================================================

    public function create(DatabaseDumpService $dumper): RedirectResponse
    {
        set_time_limit(600);
        ini_set('memory_limit', '512M');

        $path = storage_path(self::BACKUP_DIR . '/db-full-' . now()->format('Y-m-d-H-i-s') . '.sql.gz');

        try {
            $stats = $dumper->dump($path);
        } catch (\Throwable $e) {
            Log::error('Backup Center: manual backup failed', ['exception' => $e]);

            return back()->with('error', 'Backup failed: ' . $e->getMessage());
        }

        Log::info('Backup Center: manual full backup created', [
            'by' => optional(Auth::user())->email,
            'file' => basename($path),
            'tables' => $stats['tables'],
            'rows' => $stats['rows'],
        ]);

        return back()->with('success', sprintf(
            'Full backup created: %s tables, %s rows, %.1f MB.',
            number_format($stats['tables']),
            number_format($stats['rows']),
            $stats['bytes'] / 1024 / 1024
        ));
    }

    // =========================================================================
    //  POST /backup-center/create-files — zip all uploaded files/media
    // =========================================================================

    /**
     * Zip the local media roots (public uploads + private documents) into a
     * files-<timestamp>.zip in the system backup directory. Complements the
     * database backup: together they are a complete disaster-recovery pair.
     */
    public function createFiles(): RedirectResponse
    {
        set_time_limit(600);
        ini_set('memory_limit', '512M');

        if (!extension_loaded('zip')) {
            return back()->with('error', 'The PHP zip extension is not installed — files backup is unavailable.');
        }

        // Local media roots. When a disk runs on S3/R2 the files are not on
        // this server; bucket-side protection applies instead (see UI note).
        $roots = array_filter([
            'public'  => config('filesystems.disks.public.driver') === 'local'
                ? storage_path('app/public') : null,
            'private' => config('filesystems.disks.media_private.driver') === 'local'
                ? storage_path('app/private') : null,
        ]);

        if ($roots === []) {
            return back()->with('error', 'All media disks are on cloud storage — nothing to back up locally. Use bucket versioning/replication for cloud media.');
        }

        $zipPath = storage_path(self::BACKUP_DIR . '/files-' . now()->format('Y-m-d-H-i-s') . '.zip');
        File::ensureDirectoryExists(dirname($zipPath));

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE) !== true) {
            return back()->with('error', 'Could not create the backup ZIP file.');
        }

        $added = 0;

        try {
            foreach ($roots as $label => $root) {
                if (!File::isDirectory($root)) {
                    continue;
                }

                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($root, \RecursiveDirectoryIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::LEAVES_ONLY
                );

                foreach ($iterator as $item) {
                    /** @var \SplFileInfo $item */
                    if (!$item->isFile()) {
                        continue;
                    }
                    $relative = ltrim(str_replace($root, '', $item->getPathname()), '/\\');
                    $zip->addFile($item->getPathname(), $label . '/' . str_replace('\\', '/', $relative));
                    $added++;

                    if ($added % 500 === 0) {
                        set_time_limit(120);
                    }
                }
            }

            $zip->close();
        } catch (\Throwable $e) {
            @$zip->close();
            File::delete($zipPath);
            Log::error('Backup Center: files backup failed', ['exception' => $e]);

            return back()->with('error', 'Files backup failed: ' . $e->getMessage());
        }

        if ($added === 0) {
            File::delete($zipPath);

            return back()->with('error', 'No uploaded files found to back up.');
        }

        clearstatcache(true, $zipPath);
        $sizeMb = round(((int) filesize($zipPath)) / 1024 / 1024, 1);

        Log::info('Backup Center: files backup created', [
            'by' => optional(Auth::user())->email,
            'file' => basename($zipPath),
            'files' => $added,
        ]);

        return back()->with('success', sprintf(
            'Files backup created: %s files, %.1f MB (%s).',
            number_format($added),
            $sizeMb,
            basename($zipPath)
        ));
    }

    // =========================================================================
    //  GET /backup-center/download/{filename}
    // =========================================================================

    public function download(string $filename): BinaryFileResponse
    {
        $path = $this->resolveBackupPath($filename);

        return response()->download($path);
    }

    // =========================================================================
    //  DELETE /backup-center/{filename}
    // =========================================================================

    public function destroy(string $filename): RedirectResponse
    {
        $path = $this->resolveBackupPath($filename);
        File::delete($path);

        Log::info('Backup Center: backup deleted', [
            'by' => optional(Auth::user())->email,
            'file' => basename($path),
        ]);

        return back()->with('success', 'Backup deleted: ' . basename($path));
    }

    // =========================================================================
    //  POST /backup-center/restore — restore a listed backup (guarded)
    // =========================================================================

    /**
     * Full database restore. Guard rails:
     *   - user must type RESTORE to confirm,
     *   - an automatic pre-restore safety dump of the CURRENT database is
     *     taken first (so even a wrong restore is reversible),
     *   - the app is in maintenance mode for the duration,
     *   - DatabaseDumpService refuses truncated dump files.
     */
    public function restore(Request $request, DatabaseDumpService $dumper): RedirectResponse
    {
        $request->validate([
            'filename'     => 'required|string',
            'confirm_text' => 'required|in:RESTORE',
        ], [
            'confirm_text.in' => 'You must type RESTORE (in capitals) to confirm.',
        ]);

        set_time_limit(600);
        ini_set('memory_limit', '512M');

        $path = $this->resolveBackupPath((string) $request->input('filename'));
        if (str_ends_with($path, '.zip')) {
            return back()->with('error', 'Files backups cannot be restored from here — download and extract the ZIP manually.');
        }

        $safetyPath = storage_path(self::BACKUP_DIR . '/pre-restore-' . now()->format('Y-m-d-H-i-s') . '.sql.gz');

        Log::warning('Backup Center: RESTORE initiated', [
            'by' => optional(Auth::user())->email,
            'file' => basename($path),
        ]);

        try {
            Artisan::call('down');

            // Safety net: dump the current database before overwriting it.
            $dumper->dump($safetyPath);

            $statements = $dumper->restore($path);

            Artisan::call('optimize:clear');
        } catch (\Throwable $e) {
            try {
                Artisan::call('up');
            } catch (\Throwable $upError) {
                Log::critical('Backup Center: app stuck in maintenance after restore failure', [
                    'error' => $upError->getMessage(),
                ]);
            }

            Log::error('Backup Center: restore failed', ['exception' => $e]);

            return back()->with('error',
                'Restore failed: ' . $e->getMessage()
                . ' — a pre-restore safety backup of the previous state is at ' . basename($safetyPath)
                . ' (if the restore started, restore that file to get back).');
        }

        Artisan::call('up');

        Log::warning('Backup Center: RESTORE completed', [
            'by' => optional(Auth::user())->email,
            'file' => basename($path),
            'statements' => $statements,
            'safety_backup' => basename($safetyPath),
        ]);

        return back()->with('success',
            'Database restored from ' . basename($path) . ' (' . number_format($statements) . ' statements). '
            . 'A safety backup of the previous state was saved as ' . basename($safetyPath) . '.');
    }

    // =========================================================================
    //  POST /backup-center/schedule — save the automatic backup schedule
    // =========================================================================

    public function saveSchedule(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled'   => 'nullable|boolean',
            'frequency' => 'required|in:daily,weekly',
            'time'      => 'required|date_format:H:i',
            'day'       => 'required_if:frequency,weekly|nullable|integer|between:0,6',
            'keep_days' => 'required|integer|between:1,365',
        ]);

        $values = [
            self::SETTING_ENABLED   => $request->boolean('enabled') ? '1' : '0',
            self::SETTING_FREQUENCY => $data['frequency'],
            self::SETTING_TIME      => $data['time'],
            self::SETTING_DAY       => (string) ($data['day'] ?? 0),
            self::SETTING_KEEP_DAYS => (string) $data['keep_days'],
        ];

        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        return back()->with('success', 'Backup schedule saved. '
            . ($values[self::SETTING_ENABLED] === '1'
                ? 'Automatic full backups are ON.'
                : 'Automatic full backups are OFF.'));
    }

    // =========================================================================
    //  Helpers
    // =========================================================================

    /**
     * Current schedule settings with defaults.
     *
     * @return array{enabled: bool, frequency: string, time: string, day: int, keep_days: int}
     */
    public static function scheduleSettings(): array
    {
        $settings = Setting::whereIn('key', [
            self::SETTING_ENABLED,
            self::SETTING_FREQUENCY,
            self::SETTING_TIME,
            self::SETTING_DAY,
            self::SETTING_KEEP_DAYS,
        ])->pluck('value', 'key');

        return [
            'enabled'   => ($settings[self::SETTING_ENABLED] ?? '0') === '1',
            'frequency' => (string) ($settings[self::SETTING_FREQUENCY] ?? 'weekly'),
            'time'      => (string) ($settings[self::SETTING_TIME] ?? '02:30'),
            'day'       => (int) ($settings[self::SETTING_DAY] ?? 0),
            'keep_days' => (int) ($settings[self::SETTING_KEEP_DAYS] ?? 14),
        ];
    }

    /**
     * Resolve a user-supplied backup filename to its absolute path,
     * refusing anything outside the system backup directory.
     */
    private function resolveBackupPath(string $filename): string
    {
        $filename = basename($filename); // no path traversal

        if (!preg_match('/^[\w.\-]+\.(sql(\.gz)?|zip)$/', $filename)) {
            abort(404, 'Invalid backup filename.');
        }

        $path = storage_path(self::BACKUP_DIR . '/' . $filename);
        if (!File::exists($path)) {
            abort(404, 'Backup file not found.');
        }

        return $path;
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\Storage\StorageAnalyzerService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

/**
 * Storage Center — superadmin view of where disk is going, broken down by
 * module (media folder), file type and database table, plus a small set of
 * SAFE cleanup actions (temp, old logs, regenerable cache) and a report-only
 * orphan finder.
 *
 * The heavy scan is cached (StorageAnalyzerService); the page reads the cached
 * snapshot and only recomputes on "Rescan now" or the scheduled command.
 * Route middleware enforces root_admin (whole group) + demo_block (mutations),
 * mirroring the Backup Center.
 */
class StorageCenterController extends Controller
{
    public function __construct(private readonly StorageAnalyzerService $analyzer)
    {
    }

    // =====================================================================
    //  GET / — the dashboard
    // =====================================================================

    public function index(): View
    {
        $report = $this->analyzer->latest();

        return view('superadmin.storage-center', [
            'report'        => $report,
            'lastScannedAt' => $report['generated_at'] ?? null,
        ]);
    }

    // =====================================================================
    //  POST /rescan — recompute the snapshot synchronously
    // =====================================================================

    public function rescan(): RedirectResponse
    {
        try {
            $snapshot = $this->analyzer->refresh();
            $msg = 'Storage scan complete.';
            if (!empty($snapshot['truncated'])) {
                $msg .= ' Note: the scan hit its time budget and results are partial — run again or scan off-peak for a full picture.';
            }

            return back()->with('success', $msg);
        } catch (\Throwable $e) {
            Log::error('Storage rescan failed', ['error' => $e->getMessage()]);

            return back()->with('error', 'Storage scan failed: ' . $e->getMessage());
        }
    }

    // =====================================================================
    //  Cleanup actions (all SAFE / regenerable)
    // =====================================================================

    /** Delete everything under the temp scratch folders. */
    public function clearTemp(): RedirectResponse
    {
        $freed = $this->purgeDirs([
            storage_path('app/temp'),
            storage_path('app/backup-temp'),
        ]);

        return back()->with('success', "Temporary files cleared — {$this->human($freed)} freed.");
    }

    /** Delete rotated log files older than the configured retention. */
    public function pruneLogs(): RedirectResponse
    {
        $keepDays = (int) config('storage_modules.log_keep_days', 14);
        $cutoff = now()->subDays($keepDays)->getTimestamp();
        $dir = storage_path('logs');
        $freed = 0;
        $count = 0;

        if (File::isDirectory($dir)) {
            foreach (File::files($dir) as $file) {
                $name = $file->getFilename();
                // Keep the active log; only prune rotated *.log files past cutoff.
                if ($name === 'laravel.log' || !str_ends_with($name, '.log')) {
                    continue;
                }
                if ($file->getMTime() >= $cutoff) {
                    continue;
                }
                $freed += $file->getSize();
                if (@unlink($file->getPathname())) {
                    $count++;
                }
            }
        }

        return back()->with('success', "Pruned {$count} old log file(s) — {$this->human($freed)} freed.");
    }

    /** Clear regenerable framework caches (data cache + compiled views). */
    public function clearCompiledCache(): RedirectResponse
    {
        $freed = $this->purgeDirs([
            storage_path('framework/cache/data'),
            storage_path('framework/views'),
        ], keepRoot: true);

        return back()->with('success', "Compiled cache cleared — {$this->human($freed)} freed. It will regenerate automatically.");
    }

    // =====================================================================
    //  Orphan finder (report + gated bulk delete)
    // =====================================================================

    /** Show the orphan review page. */
    public function orphans(): View
    {
        return view('superadmin.storage-orphans', [
            'groups' => $this->analyzer->detectOrphans(),
        ]);
    }

    /**
     * Delete a set of explicitly-selected orphan files. Every path is
     * re-validated against the curated folders + still-unreferenced before
     * unlinking, so a stale form can never delete a live or out-of-scope file.
     */
    public function deleteOrphans(Request $request): RedirectResponse
    {
        $selected = (array) $request->input('paths', []);
        if (empty($selected)) {
            return back()->with('warning', 'No files were selected.');
        }

        // Re-run detection and index every current candidate by its path, so
        // we only ever delete something the analyzer just confirmed is orphaned.
        $allowed = [];
        foreach ($this->analyzer->detectOrphans() as $group) {
            if ($group['skipped_reason'] !== null) {
                continue;
            }
            foreach ($group['candidates'] as $cand) {
                $allowed[$cand['path']] = $group['disk'];
            }
        }

        $freed = 0;
        $count = 0;
        $rejected = 0;

        foreach ($selected as $rel) {
            $rel = str_replace('\\', '/', (string) $rel);
            if (!isset($allowed[$rel]) || str_contains($rel, '..')) {
                $rejected++;
                continue; // not a confirmed orphan (or path traversal) — refuse
            }

            $diskName = $allowed[$rel];
            $base = $diskName === 'public' ? storage_path('app/public') : storage_path('app/' . $diskName);
            $full = $base . '/' . $rel;

            if (is_file($full)) {
                $freed += @filesize($full) ?: 0;
                if (@unlink($full)) {
                    $count++;
                }
            }
        }

        Log::info('Storage orphans deleted', ['count' => $count, 'bytes' => $freed, 'rejected' => $rejected]);

        $msg = "Deleted {$count} orphan file(s) — {$this->human($freed)} freed.";
        if ($rejected > 0) {
            $msg .= " {$rejected} selection(s) were skipped (no longer confirmed as orphans).";
        }

        return back()->with('success', $msg);
    }

    // =====================================================================
    //  Helpers
    // =====================================================================

    /**
     * Delete all files under the given directories. When $keepRoot is true the
     * top directory is preserved (contents wiped); otherwise the whole tree is
     * cleaned and recreated empty. Returns bytes freed.
     */
    private function purgeDirs(array $dirs, bool $keepRoot = false): int
    {
        $freed = 0;

        foreach ($dirs as $dir) {
            if (!File::isDirectory($dir)) {
                continue;
            }

            // Sum sizes before deletion.
            try {
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::LEAVES_ONLY
                );
                foreach ($iterator as $file) {
                    if ($file->isFile()) {
                        $freed += $file->getSize();
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Storage purge size failed', ['dir' => $dir, 'error' => $e->getMessage()]);
            }

            // Remove children (keep a .gitignore if present so the folder stays tracked).
            foreach (File::directories($dir) as $sub) {
                File::deleteDirectory($sub);
            }
            foreach (File::files($dir) as $file) {
                if ($file->getFilename() === '.gitignore') {
                    continue;
                }
                @unlink($file->getPathname());
            }
        }

        return $freed;
    }

    private function human(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = (int) floor(log($bytes, 1024));
        $i = min($i, count($units) - 1);

        return round($bytes / (1024 ** $i), 2) . ' ' . $units[$i];
    }
}

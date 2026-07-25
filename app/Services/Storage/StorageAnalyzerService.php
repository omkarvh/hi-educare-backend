<?php

declare(strict_types=1);

namespace App\Services\Storage;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * StorageAnalyzerService — the compute engine behind the superadmin Storage
 * Center. It walks the local filesystem + inspects information_schema to build
 * one "snapshot" describing where disk is going: by module (media folder), by
 * file type, by database table, plus other system buckets (logs/backups/temp).
 *
 * The snapshot is expensive to build on a large media tree, so it is computed
 * on a schedule (or an explicit "Rescan now") and cached to a JSON file. The
 * page reads latest() and never triggers a walk itself.
 *
 * Cloud disks (S3/R2/Wasabi) are handled best-effort: a local walk is skipped
 * and a lightweight object listing is tallied instead, flagged `approximate`.
 */
class StorageAnalyzerService
{
    /** Where the cached snapshot lives (relative to storage/app). */
    private const SNAPSHOT_PATH = 'private/reports/storage-snapshot.json';

    /** Setting key holding the ISO timestamp of the last successful scan. */
    public const SETTING_LAST_SCANNED = 'storage_last_scanned_at';

    /** How many individual largest files to keep in the snapshot. */
    private const LARGEST_FILES_LIMIT = 25;

    /** Wall-clock budget for the filesystem walk (seconds). */
    private const WALK_BUDGET_SECONDS = 45;

    private float $walkDeadline = 0.0;
    private bool $truncated = false;

    // =====================================================================
    //  Public API
    // =====================================================================

    /**
     * Build a fresh snapshot. Pure computation — does NOT persist.
     */
    public function scan(): array
    {
        @set_time_limit(120);
        $this->walkDeadline = microtime(true) + self::WALK_BUDGET_SECONDS;
        $this->truncated = false;

        $disk       = $this->diskUsage();
        $database   = $this->databaseUsage();
        $mediaLocal = $this->mediaUsage();       // modules + file types + largest files
        $other      = $this->otherStorage();

        return [
            'generated_at' => now()->toIso8601String(),
            'truncated'    => $this->truncated,
            'disk'         => $disk,
            'database'     => $database,
            'modules'      => $mediaLocal['modules'],
            'module_groups'=> $mediaLocal['groups'],
            'file_types'   => $mediaLocal['file_types'],
            'largest_files'=> $mediaLocal['largest_files'],
            'media_total'  => $mediaLocal['total_bytes'],
            'media_files'  => $mediaLocal['total_files'],
            'cloud'        => $mediaLocal['cloud'],
            'other'        => $other,
        ];
    }

    /**
     * Persist a snapshot to the cached JSON file and stamp the Setting.
     */
    public function persist(array $snapshot): void
    {
        $dir = storage_path('app/private/reports');
        if (!File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        File::put(
            storage_path('app/' . self::SNAPSHOT_PATH),
            json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );

        Setting::updateOrCreate(
            ['key' => self::SETTING_LAST_SCANNED],
            ['value' => $snapshot['generated_at'] ?? now()->toIso8601String()]
        );
    }

    /**
     * Read the latest cached snapshot, or null if a scan has never run.
     */
    public function latest(): ?array
    {
        $path = storage_path('app/' . self::SNAPSHOT_PATH);
        if (!File::exists($path)) {
            return null;
        }

        $decoded = json_decode(File::get($path), true);

        return is_array($decoded) ? $decoded : null;
    }

    /** Convenience: run + persist in one call (used by command & controller). */
    public function refresh(): array
    {
        $snapshot = $this->scan();
        $this->persist($snapshot);

        return $snapshot;
    }

    // =====================================================================
    //  Disk
    // =====================================================================

    private function diskUsage(): array
    {
        $total = @disk_total_space(base_path()) ?: 0;
        $free  = @disk_free_space(base_path()) ?: 0;
        $used  = max(0, $total - $free);

        return [
            'total_bytes' => (int) $total,
            'free_bytes'  => (int) $free,
            'used_bytes'  => (int) $used,
            'used_percent'=> $total > 0 ? round($used / $total * 100, 1) : 0.0,
        ];
    }

    // =====================================================================
    //  Database (per-table via information_schema)
    // =====================================================================

    private function databaseUsage(): array
    {
        $tables = [];
        $totalBytes = 0;
        $totalRows = 0;

        try {
            $dbName = DB::getDatabaseName();
            $rows = DB::select(
                "SELECT table_name AS name,
                        (data_length + index_length) AS size_bytes,
                        data_length  AS data_bytes,
                        index_length AS index_bytes,
                        table_rows   AS row_count
                 FROM information_schema.tables
                 WHERE table_schema = ?
                 ORDER BY size_bytes DESC",
                [$dbName]
            );

            foreach ($rows as $r) {
                $size = (int) $r->size_bytes;
                $tables[] = [
                    'name'        => $r->name,
                    'size_bytes'  => $size,
                    'data_bytes'  => (int) $r->data_bytes,
                    'index_bytes' => (int) $r->index_bytes,
                    'rows'        => (int) $r->row_count,
                ];
                $totalBytes += $size;
                $totalRows  += (int) $r->row_count;
            }
        } catch (\Throwable $e) {
            Log::warning('StorageAnalyzer: DB usage failed', ['error' => $e->getMessage()]);
        }

        return [
            'total_bytes' => $totalBytes,
            'total_rows'  => $totalRows,
            'table_count' => count($tables),
            'tables'      => $tables,
        ];
    }

    // =====================================================================
    //  Media — modules, file types, largest files
    // =====================================================================

    private function mediaUsage(): array
    {
        $folderMap = (array) config('storage_modules.folders', []);
        $extMap    = $this->flattenExtensionMap();

        $modules      = [];   // per top-level folder
        $fileTypes    = $this->emptyFileTypeBuckets();
        $largest      = [];   // running list, trimmed at the end
        $totalBytes   = 0;
        $totalFiles   = 0;
        $cloudNotes   = [];

        foreach ($this->mediaRoots() as $rootMeta) {
            [$diskName, $rootPath, $isCloud] = [$rootMeta['disk'], $rootMeta['path'], $rootMeta['cloud']];

            if ($isCloud) {
                $cloud = $this->cloudTally($diskName);
                if ($cloud !== null) {
                    $totalBytes += $cloud['bytes'];
                    $totalFiles += $cloud['files'];
                    $cloudNotes[] = $cloud['note'];
                    foreach ($cloud['modules'] as $slug => $m) {
                        $modules[$slug] = $this->mergeModule($modules[$slug] ?? null, $slug, $m['bytes'], $m['files'], $folderMap);
                    }
                }
                continue;
            }

            if (!is_dir($rootPath)) {
                continue;
            }

            // Each immediate subdirectory of the disk root is a "folder"/module.
            foreach (File::directories($rootPath) as $folderPath) {
                $slug = basename($folderPath);
                $agg  = $this->walkFolder($folderPath, $extMap, $fileTypes, $largest, $slug, $diskName);

                $modules[$slug] = $this->mergeModule($modules[$slug] ?? null, $slug, $agg['bytes'], $agg['files'], $folderMap);
                $totalBytes += $agg['bytes'];
                $totalFiles += $agg['files'];
            }

            // Loose files directly under the disk root (rare) roll up as "root".
            foreach (File::files($rootPath) as $file) {
                $size = $file->getSize();
                $modules['_root'] = $this->mergeModule($modules['_root'] ?? null, '_root', $size, 1, $folderMap);
                $this->recordFileType($fileTypes, $extMap, $file->getExtension(), $size);
                $this->recordLargest($largest, $diskName . ':' . $file->getFilename(), $size, 'Root');
                $totalBytes += $size;
                $totalFiles += 1;
            }
        }

        // Sort modules by size desc.
        usort($modules, fn ($a, $b) => $b['bytes'] <=> $a['bytes']);

        // Roll modules up into product "groups".
        $groups = [];
        foreach ($modules as $m) {
            $g = $m['module'];
            $groups[$g] ??= ['module' => $g, 'bytes' => 0, 'files' => 0];
            $groups[$g]['bytes'] += $m['bytes'];
            $groups[$g]['files'] += $m['files'];
        }
        $groups = array_values($groups);
        usort($groups, fn ($a, $b) => $b['bytes'] <=> $a['bytes']);

        // Trim + sort largest files.
        usort($largest, fn ($a, $b) => $b['bytes'] <=> $a['bytes']);
        $largest = array_slice($largest, 0, self::LARGEST_FILES_LIMIT);

        // File types → array with percentages later in the view.
        $fileTypesOut = [];
        foreach ($fileTypes as $cat => $data) {
            if ($data['files'] === 0 && $data['bytes'] === 0) {
                continue;
            }
            $fileTypesOut[] = ['category' => $cat, 'bytes' => $data['bytes'], 'files' => $data['files']];
        }
        usort($fileTypesOut, fn ($a, $b) => $b['bytes'] <=> $a['bytes']);

        return [
            'modules'       => $modules,
            'groups'        => $groups,
            'file_types'    => $fileTypesOut,
            'largest_files' => $largest,
            'total_bytes'   => $totalBytes,
            'total_files'   => $totalFiles,
            'cloud'         => $cloudNotes,
        ];
    }

    /**
     * Recursively walk one folder, accumulating bytes/files, feeding file-type
     * buckets and the largest-files list. Honours the wall-clock budget.
     *
     * @return array{bytes:int,files:int}
     */
    private function walkFolder(string $path, array $extMap, array &$fileTypes, array &$largest, string $moduleSlug, string $diskName): array
    {
        $bytes = 0;
        $files = 0;

        try {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );

            foreach ($iterator as $file) {
                if (!$file->isFile()) {
                    continue;
                }

                if (microtime(true) > $this->walkDeadline) {
                    $this->truncated = true;
                    break;
                }

                $size = $file->getSize();
                $bytes += $size;
                $files += 1;

                $this->recordFileType($fileTypes, $extMap, strtolower($file->getExtension()), $size);
                $this->recordLargest(
                    $largest,
                    $moduleSlug . '/' . $file->getFilename(),
                    $size,
                    $moduleSlug
                );
            }
        } catch (\Throwable $e) {
            Log::warning('StorageAnalyzer: walk failed', ['path' => $path, 'error' => $e->getMessage()]);
        }

        return ['bytes' => $bytes, 'files' => $files];
    }

    private function mergeModule(?array $existing, string $slug, int $bytes, int $files, array $folderMap): array
    {
        $meta = $folderMap[$slug] ?? null;
        $label = $meta['label'] ?? $this->humanize($slug);
        $icon  = $meta['icon'] ?? 'fa-folder';
        $module= $meta['module'] ?? 'Other';

        if ($existing === null) {
            return [
                'slug'   => $slug,
                'label'  => $label,
                'icon'   => $icon,
                'module' => $module,
                'bytes'  => $bytes,
                'files'  => $files,
            ];
        }

        $existing['bytes'] += $bytes;
        $existing['files'] += $files;

        return $existing;
    }

    // =====================================================================
    //  Other system storage (logs, backups, framework cache, temp, updates)
    // =====================================================================

    private function otherStorage(): array
    {
        $buckets = [
            'logs'      => ['label' => 'Application Logs',   'icon' => 'fa-file-alt',  'paths' => [storage_path('logs')]],
            'backups'   => ['label' => 'Database Backups',   'icon' => 'fa-database',  'paths' => [storage_path('app/backups')]],
            'framework' => ['label' => 'Framework Cache',    'icon' => 'fa-bolt',      'paths' => [storage_path('framework')]],
            'temp'      => ['label' => 'Temporary Files',    'icon' => 'fa-hourglass-half', 'paths' => [storage_path('app/temp'), storage_path('app/backup-temp')]],
            'updates'   => ['label' => 'Updates & App Dist', 'icon' => 'fa-cloud-download-alt', 'paths' => [storage_path('app/updates'), storage_path('app/app-dist')]],
        ];

        $out = [];
        foreach ($buckets as $key => $b) {
            $bytes = 0;
            $files = 0;
            foreach ($b['paths'] as $p) {
                if (is_dir($p)) {
                    $agg = $this->quickDirSize($p);
                    $bytes += $agg['bytes'];
                    $files += $agg['files'];
                }
            }
            $out[] = [
                'key'   => $key,
                'label' => $b['label'],
                'icon'  => $b['icon'],
                'bytes' => $bytes,
                'files' => $files,
            ];
        }

        usort($out, fn ($a, $b) => $b['bytes'] <=> $a['bytes']);

        return $out;
    }

    /**
     * Fast recursive size of a directory (no file-type/largest bookkeeping).
     *
     * @return array{bytes:int,files:int}
     */
    private function quickDirSize(string $path): array
    {
        $bytes = 0;
        $files = 0;

        try {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );
            foreach ($iterator as $file) {
                if ($file->isFile()) {
                    $bytes += $file->getSize();
                    $files += 1;
                    if (microtime(true) > $this->walkDeadline) {
                        $this->truncated = true;
                        break;
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('StorageAnalyzer: quickDirSize failed', ['path' => $path, 'error' => $e->getMessage()]);
        }

        return ['bytes' => $bytes, 'files' => $files];
    }

    // =====================================================================
    //  Cloud (best-effort)
    // =====================================================================

    /**
     * Tally a cloud disk via the Storage facade. Best-effort and potentially
     * slow — returns null on failure so the page still renders.
     *
     * @return array{bytes:int,files:int,modules:array,note:string}|null
     */
    private function cloudTally(string $diskName): ?array
    {
        try {
            $disk = Storage::disk($diskName);
            $bytes = 0;
            $files = 0;
            $modules = [];

            foreach ($disk->allFiles() as $relPath) {
                if (microtime(true) > $this->walkDeadline) {
                    $this->truncated = true;
                    break;
                }
                $size = (int) $disk->size($relPath);
                $bytes += $size;
                $files += 1;

                $slug = strtok($relPath, '/') ?: '_root';
                $modules[$slug] ??= ['bytes' => 0, 'files' => 0];
                $modules[$slug]['bytes'] += $size;
                $modules[$slug]['files'] += 1;
            }

            return [
                'bytes'   => $bytes,
                'files'   => $files,
                'modules' => $modules,
                'note'    => "Cloud disk “{$diskName}” tallied via object listing — may be approximate/slower.",
            ];
        } catch (\Throwable $e) {
            Log::warning('StorageAnalyzer: cloud tally failed', ['disk' => $diskName, 'error' => $e->getMessage()]);

            return null;
        }
    }

    // =====================================================================
    //  Orphan detection (curated, safe subset — used by the controller)
    // =====================================================================

    /**
     * Detect candidate orphan files: files on disk in a curated folder whose
     * relative path is referenced by NO configured DB column, and that are
     * older than the configured minimum age. Report-only; deletion is a
     * separate, explicitly-confirmed controller action.
     *
     * @return array<int,array{folder:string,disk:string,candidates:array,skipped_reason:?string,referenced:int,scanned:int,bytes:int}>
     */
    public function detectOrphans(): array
    {
        $maps    = (array) config('storage_modules.orphan_maps', []);
        $minAge  = (int) config('storage_modules.orphan_min_age_days', 7);
        $cutoff  = now()->subDays($minAge)->getTimestamp();
        $results = [];

        foreach ($maps as $folder => $cfg) {
            $diskName = $cfg['disk'] ?? 'public';

            // Cloud folders are not offered for orphan deletion in v1.
            if ($this->diskIsCloud($diskName)) {
                $results[] = $this->orphanResult($folder, $diskName, [], 'Cloud disk — orphan cleanup disabled.', 0, 0);
                continue;
            }

            $referenced = $this->collectReferencedPaths($cfg['references'] ?? [], $skipReason);
            if ($skipReason !== null) {
                $results[] = $this->orphanResult($folder, $diskName, [], $skipReason, 0, 0);
                continue;
            }

            $root = storage_path('app/' . ($diskName === 'public' ? 'public' : $diskName) . '/' . $folder);
            if (!is_dir($root)) {
                $results[] = $this->orphanResult($folder, $diskName, [], 'Folder does not exist.', count($referenced), 0);
                continue;
            }

            $candidates = [];
            $scanned = 0;
            try {
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::LEAVES_ONLY
                );
                foreach ($iterator as $file) {
                    if (!$file->isFile()) {
                        continue;
                    }
                    $scanned++;
                    // Relative path from the disk root, forward slashes.
                    $rel = $folder . '/' . str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));

                    if (isset($referenced[$rel])) {
                        continue;
                    }
                    if ($file->getMTime() > $cutoff) {
                        continue; // too new — may belong to an in-flight record
                    }

                    $candidates[] = [
                        'path'  => $rel,
                        'bytes' => $file->getSize(),
                        'mtime' => $file->getMTime(),
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('StorageAnalyzer: orphan scan failed', ['folder' => $folder, 'error' => $e->getMessage()]);
            }

            usort($candidates, fn ($a, $b) => $b['bytes'] <=> $a['bytes']);
            $results[] = $this->orphanResult($folder, $diskName, $candidates, null, count($referenced), $scanned);
        }

        return $results;
    }

    /**
     * Gather the set of relative paths referenced by the given DB references.
     * Sets $skipReason (by-ref) if any table/column is missing, so the caller
     * can refuse to offer that folder rather than risk a false positive.
     *
     * @return array<string,true> keyed by relative path for O(1) lookup
     */
    private function collectReferencedPaths(array $references, ?string &$skipReason): array
    {
        $skipReason = null;
        $set = [];

        foreach ($references as $ref) {
            $table = $ref['table'] ?? null;
            $cols  = $ref['columns'] ?? [];

            if (!$table || !Schema::hasTable($table)) {
                $skipReason = "Reference table “{$table}” not found — orphan cleanup disabled for safety.";

                return [];
            }

            $validCols = [];
            foreach ($cols as $col) {
                if (Schema::hasColumn($table, $col)) {
                    $validCols[] = $col;
                } else {
                    $skipReason = "Column “{$table}.{$col}” not found — orphan cleanup disabled for safety.";

                    return [];
                }
            }

            foreach ($validCols as $col) {
                // withTrashed-agnostic raw query; ignore global scopes so we
                // never miss a soft-deleted-but-still-on-disk reference.
                DB::table($table)
                    ->whereNotNull($col)
                    ->where($col, '<>', '')
                    ->pluck($col)
                    ->each(function ($val) use (&$set) {
                        $set[str_replace('\\', '/', (string) $val)] = true;
                    });
            }
        }

        return $set;
    }

    private function orphanResult(string $folder, string $disk, array $candidates, ?string $skip, int $referenced, int $scanned): array
    {
        return [
            'folder'         => $folder,
            'disk'           => $disk,
            'candidates'     => $candidates,
            'skipped_reason' => $skip,
            'referenced'     => $referenced,
            'scanned'        => $scanned,
            'bytes'          => array_sum(array_column($candidates, 'bytes')),
        ];
    }

    // =====================================================================
    //  Helpers
    // =====================================================================

    /**
     * The local/cloud media roots to inspect: the `public` and `media_private`
     * disks plus the raw `private` root. De-duplicated by resolved path.
     *
     * @return array<int,array{disk:string,path:string,cloud:bool}>
     */
    private function mediaRoots(): array
    {
        $roots = [];
        $seen  = [];

        foreach (['public', 'media_private'] as $diskName) {
            if (!config("filesystems.disks.$diskName")) {
                continue;
            }
            $cloud = $this->diskIsCloud($diskName);
            $path  = $cloud ? '' : (string) config("filesystems.disks.$diskName.root", '');
            $key   = $cloud ? "cloud:$diskName" : $path;

            if ($key === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $roots[] = ['disk' => $diskName, 'path' => $path, 'cloud' => $cloud];
        }

        // Raw private root (storage/app/private) if not already covered.
        $privateRoot = storage_path('app/private');
        if (!isset($seen[$privateRoot]) && is_dir($privateRoot)) {
            $roots[] = ['disk' => 'private', 'path' => $privateRoot, 'cloud' => false];
        }

        return $roots;
    }

    private function diskIsCloud(string $diskName): bool
    {
        return config("filesystems.disks.$diskName.driver") === 's3';
    }

    /** @return array<string,string> extension => category */
    private function flattenExtensionMap(): array
    {
        $map = [];
        foreach ((array) config('storage_modules.file_types', []) as $category => $exts) {
            foreach ($exts as $ext) {
                $map[strtolower($ext)] = $category;
            }
        }

        return $map;
    }

    private function emptyFileTypeBuckets(): array
    {
        $buckets = [];
        foreach (array_keys((array) config('storage_modules.file_types', [])) as $cat) {
            $buckets[$cat] = ['bytes' => 0, 'files' => 0];
        }
        $buckets['other'] = ['bytes' => 0, 'files' => 0];

        return $buckets;
    }

    private function recordFileType(array &$fileTypes, array $extMap, string $ext, int $size): void
    {
        $cat = $extMap[strtolower($ext)] ?? 'other';
        if (!isset($fileTypes[$cat])) {
            $fileTypes[$cat] = ['bytes' => 0, 'files' => 0];
        }
        $fileTypes[$cat]['bytes'] += $size;
        $fileTypes[$cat]['files'] += 1;
    }

    /**
     * Keep a bounded largest-files list without sorting on every push: append,
     * and only trim once it grows well past the limit.
     */
    private function recordLargest(array &$largest, string $path, int $size, string $module): void
    {
        $largest[] = ['path' => $path, 'bytes' => $size, 'module' => $module];

        if (count($largest) > self::LARGEST_FILES_LIMIT * 8) {
            usort($largest, fn ($a, $b) => $b['bytes'] <=> $a['bytes']);
            $largest = array_slice($largest, 0, self::LARGEST_FILES_LIMIT);
        }
    }

    private function humanize(string $slug): string
    {
        return ucwords(str_replace(['_', '-'], ' ', $slug));
    }
}

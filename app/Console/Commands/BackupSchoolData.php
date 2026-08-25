<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Mail\SchoolBackupNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\File;
use ZipArchive;
use App\Services\DailySummaryService;
use App\Services\Tenancy\SchoolDataMap;

class BackupSchoolData extends Command
{
    protected $signature = 'school:backup {--school=*} {--no-email : Skip sending email notification} {--no-summary : Skip generating financial summary} {--no-offsite : Skip off-site replication}';
    protected $description = 'Create a portable, schema-versioned backup for a specific school (pure PHP/PDO, no mysqldump).';

    /** Tenant boundary resolution is owned by the shared {@see SchoolDataMap} service. */
    private SchoolDataMap $map;

    private int $currentSchoolId;
    /** @var string[] */
    private array $tenantTables = [];
    /** @var array<string, array<string, string>> */
    private array $resolvedDependentScope = [];
    /** @var array<string, int[]> */
    private array $belongsToParents = [];

    public function handle(SchoolDataMap $map): int
    {
        $this->map = $map;

        if (!class_exists('ZipArchive')) {
            $this->error('FATAL: The ZipArchive PHP extension is required.');
            return 1;
        }

        $schools = $this->option('school')
            ? School::whereIn('id', $this->option('school'))->get()
            : School::where('status', 'active')->get();

        if ($schools->isEmpty()) {
            $this->info('No matching schools found.');
            return 0;
        }

        foreach ($schools as $school) {
            $this->line("\n--- Processing School: #{$school->id} ({$school->name}) ---");
            $this->tenantTables = [];
            $this->resolvedDependentScope = [];
            $this->belongsToParents = [];
            $this->processSchoolBackup($school);
        }

        return 0;
    }

    private function processSchoolBackup(School $school): void
    {
        $tempSqlFile = null;
        $tempManifestFile = null;

        try {
            $this->currentSchoolId = $school->id;
            $dbName = DB::connection()->getConfig()['database'];

            // STAGE 1: Categorise tables
            $this->info('-> Analysing database schema...');
            $allTables = $this->map->allTableNames();
            $this->tenantTables = $this->map->tenantTables();
            $globalTables = $this->map->globalTables();

            $this->line('   - Total: ' . count($allTables) . ' | Tenant: ' . count($this->tenantTables) . ' | Global: ' . count($globalTables));

            // STAGE 2: Resolve dependent scope
            $this->info('-> Resolving dependent table scope...');
            $this->resolvedDependentScope = $this->map->dependentScope();
            $dependentOnlyTables = $this->map->dependentOnlyTables();
            $this->line('   - Dependent tables: ' . count($dependentOnlyTables));

            // STAGE 3: Detect BelongsTo parent tables (FIX #1)
            $this->info('-> Detecting BelongsTo parent tables...');
            $this->belongsToParents = $this->map->collectBelongsToParents($school->id);
            $this->line('   - BelongsTo parents: ' . count($this->belongsToParents) . ' tables ('
                . array_sum(array_map('count', $this->belongsToParents)) . ' records)');

            // STAGE 4: Build manifest
            $this->info('-> Building schema manifest...');
            $manifest = $this->buildManifest($school, $this->tenantTables, $globalTables, $dbName);
            $tempManifestFile = storage_path("app/backups/temp_manifest_{$school->id}_" . time() . '.json');
            File::ensureDirectoryExists(dirname($tempManifestFile));
            File::put($tempManifestFile, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            // STAGE 5: Generate SQL dump
            $this->info('-> Generating SQL dump via PDO...');
            $tempSqlFile = storage_path("app/backups/temp_backup_{$school->id}_" . time() . '.sql');
            $handle = fopen($tempSqlFile, 'w');
            if (!$handle) {
                throw new \RuntimeException("Cannot create temp SQL file: {$tempSqlFile}");
            }

            fwrite($handle, "-- School Backup: {$school->name} (ID: {$school->id})\n");
            fwrite($handle, "-- Generated: " . now()->toIso8601String() . "\n");
            fwrite($handle, "-- Engine: Pure PHP/PDO (schema-versioned, v5)\n\n");

            // 5a. School master record
            $this->dumpSchoolRecord($handle, $school);

            // 5b. Tenant tables
            $tenantRowCount = 0;
            foreach ($this->tenantTables as $tableName) {
                $tenantRowCount += $this->dumpTenantTable($handle, $tableName, $school->id);
            }
            $this->info("-> Tenant dump: {$tenantRowCount} rows.");
            fclose($handle);

            // 5c. Dependent tables (appended)
            $this->info('-> Dumping dependent tables...');
            $handle = fopen($tempSqlFile, 'a');
            $dependentRowCount = 0;
            foreach ($dependentOnlyTables as $depTable => $fkMapping) {
                $fkColumn = array_key_first($fkMapping);
                $parentTable = $fkMapping[$fkColumn];
                $parentIds = $this->map->parentIdsRecursive($parentTable, $school->id);
                $dependentRowCount += $this->dumpTableByParentIds($handle, $depTable, $fkColumn, $parentIds, 'Dependent');
            }
            $this->info("-> Dependent dump: {$dependentRowCount} rows across " . count($dependentOnlyTables) . ' tables.');

            // 5d. BelongsTo parent records (INSERT IGNORE)
            $this->info('-> Dumping BelongsTo parent records...');
            $belongsToRowCount = 0;
            foreach ($this->belongsToParents as $parentTable => $ids) {
                $belongsToRowCount += $this->dumpBelongsToParentTable($handle, $parentTable, $ids);
            }
            $this->info("-> BelongsTo dump: {$belongsToRowCount} rows across " . count($this->belongsToParents) . ' tables.');
            fclose($handle);

            // STAGE 6: Create ZIP
            $destinationFolder = "school-backups/school_{$school->id}";
            $fullDirPath = storage_path("app/backups/{$destinationFolder}");
            File::ensureDirectoryExists($fullDirPath);

            $destinationFilename = 'backup-' . now()->format('Y-m-d-H-i-s') . '.zip';
            $destinationPath = "{$destinationFolder}/{$destinationFilename}";
            $fullPathToZip = storage_path("app/backups/{$destinationPath}");

            $zip = new ZipArchive();
            if ($zip->open($fullPathToZip, ZipArchive::CREATE) !== true) {
                throw new \RuntimeException("Cannot create zip: {$fullPathToZip}");
            }

            $zip->addFile($tempSqlFile, 'database.sql');
            $zip->addFile($tempManifestFile, 'manifest.json');

            // STAGE 7: Add linked files
            $this->info('-> Scanning for linked files...');
            $sqlStream = fopen($tempSqlFile, 'r');
            $filePaths = $this->extractFilePathsFromStream($sqlStream);
            fclose($sqlStream);

            $filesAdded = 0;
            foreach ($filePaths as $filePath) {
                // Private PII (documents, marksheets, …) now lives on the
                // media_private disk; resolve each path to its real disk so the
                // backup never silently drops those files.
                $storageDisk = Storage::disk(\App\Support\Media::existingDiskName($filePath));
                if ($storageDisk->exists($filePath)) {
                    $zip->addFile($storageDisk->path($filePath), $filePath);
                    $filesAdded++;
                }
            }
            $zip->close();
            $this->info("-> Added {$filesAdded} files. Backup saved: {$destinationPath}");

            // STAGE 8: Financial summary
            $summaryData = [];
            if (!$this->option('no-summary')) {
                try {
                    $summaryService = new DailySummaryService($school);
                    $summaryData = $summaryService->generateReport();
                } catch (\Exception $e) {
                    $this->warn('-> Summary failed (non-critical): ' . $e->getMessage());
                }
            }

            // STAGE 9: Email
            if (!$this->option('no-email')) {
                $this->sendBackupNotification($school, $destinationPath, $summaryData);
            }

            // STAGE 10: Off-site replication (the school's own R2 / B2 / Telegram).
            // Runs independently of email so --no-email backups are still replicated.
            if (!$this->option('no-offsite')) {
                $this->replicateOffsite($school, $fullPathToZip);
            }

        } catch (\Exception $e) {
            $this->error('-> FAILED: ' . $e->getMessage());
            Log::error("Backup failed for school #{$school->id}", ['exception' => $e]);
        } finally {
            if ($tempSqlFile && File::exists($tempSqlFile)) File::delete($tempSqlFile);
            if ($tempManifestFile && File::exists($tempManifestFile)) File::delete($tempManifestFile);
        }
    }

    private function dumpSchoolRecord($handle, School $school): void
    {
        $row = DB::table('schools')->where('id', $school->id)->first();
        if (!$row) return;

        $row = (array)$row;
        $columns = array_keys($row);
        $values = $this->formatRowValues($row);

        fwrite($handle, "\n-- School master record\n");
        fwrite($handle, 'INSERT INTO `schools` (`' . implode('`, `', $columns) . "`) VALUES\n({$values});\n");
    }

    private function dumpTenantTable($handle, string $tableName, int $schoolId): int
    {
        $total = DB::table($tableName)->where('school_id', $schoolId)->count();
        if ($total === 0) return 0;

        fwrite($handle, "\n-- Tenant table: `{$tableName}` ({$total} rows)\n");

        $columns = null;
        $written = 0;

        $query = DB::table($tableName)->where('school_id', $schoolId);
        foreach ($this->orderColumnsFor($tableName) as $orderColumn) {
            $query->orderBy($orderColumn);
        }

        $query->chunk(500, function ($rows) use ($handle, $tableName, &$columns, &$written) {
            if ($columns === null) {
                $columns = array_keys((array)$rows->first());
            }
            $groups = [];
            foreach ($rows as $row) {
                $groups[] = '(' . $this->formatRowValues((array)$row) . ')';
            }
            fwrite($handle, 'INSERT INTO `' . $tableName . '` (`' . implode('`, `', $columns) . "`) VALUES\n");
            fwrite($handle, implode(",\n", $groups) . ";\n");
            $written += count($groups);
        });

        return $written;
    }

    /**
     * Deterministic ordering for offset/chunk pagination. Tables without an
     * `id` column (composite-key pivots like `school_gateway`) are ordered by
     * their primary-key columns; as a last resort, by every column.
     */
    private function orderColumnsFor(string $tableName): array
    {
        $meta = $this->map->columnsDetailed($tableName);
        if (isset($meta['id'])) {
            return ['id'];
        }
        $primary = array_keys(array_filter($meta, fn ($col) => $col['key'] === 'PRI'));
        return $primary ?: array_keys($meta);
    }

    /**
     * Dump rows from a dependent table using pre-resolved parent IDs.
     * FIX #3: Added orderBy before offset pagination.
     */
    private function dumpTableByParentIds($handle, string $tableName, string $fkColumn, Collection $parentIds, string $label = 'Dependent'): int
    {
        if ($parentIds->isEmpty()) return 0;

        $total = DB::table($tableName)->whereIn($fkColumn, $parentIds)->count();
        if ($total === 0) return 0;

        fwrite($handle, "\n-- {$label} table: `{$tableName}` ({$total} rows via {$fkColumn})\n");

        $columns = null;
        $written = 0;
        $chunkSize = 500;
        $offset = 0;

        $orderColumns = $this->orderColumnsFor($tableName);

        while (true) {
            $query = DB::table($tableName)->whereIn($fkColumn, $parentIds);
            foreach ($orderColumns as $orderColumn) {
                $query->orderBy($orderColumn);
            }
            $rows = $query
                ->offset($offset)
                ->limit($chunkSize)
                ->get();

            if ($rows->isEmpty()) break;

            if ($columns === null) {
                $columns = array_keys((array)$rows->first());
            }

            $groups = [];
            foreach ($rows as $row) {
                $groups[] = '(' . $this->formatRowValues((array)$row) . ')';
            }

            fwrite($handle, 'INSERT INTO `' . $tableName . '` (`' . implode('`, `', $columns) . "`) VALUES\n");
            fwrite($handle, implode(",\n", $groups) . ";\n");
            $written += count($groups);
            $offset += $chunkSize;
        }

        return $written;
    }

    /**
     * Dump specific rows from a BelongsTo parent table using INSERT IGNORE
     * so existing records in the target DB are not overwritten.
     */
    private function dumpBelongsToParentTable($handle, string $tableName, array $ids): int
    {
        if (empty($ids)) return 0;

        $rows = DB::table($tableName)->whereIn('id', $ids)->orderBy('id')->get();
        $total = $rows->count();
        if ($total === 0) return 0;

        $columns = array_keys((array)$rows->first());
        $groups = [];
        foreach ($rows as $row) {
            $groups[] = '(' . $this->formatRowValues((array)$row) . ')';
        }

        fwrite($handle, "\n-- BelongsTo parent table: `{$tableName}` ({$total} rows, INSERT IGNORE)\n");
        fwrite($handle, 'INSERT IGNORE INTO `' . $tableName . '` (`' . implode('`, `', $columns) . "`) VALUES\n");
        fwrite($handle, implode(",\n", $groups) . ";\n");

        return $total;
    }

    /**
     * FIX #6: Manifest now records full resolved dependent scope + BelongsTo parents.
     */
    private function buildManifest(School $school, array $tenantTables, array $globalTables, string $dbName): array
    {
        $tableSchemas = ['schools' => $this->map->tableColumns('schools')];
        foreach ($tenantTables as $t) {
            $tableSchemas[$t] = $this->map->tableColumns($t);
        }

        $allDependentTables = array_keys($this->map->dependentOnlyTables());

        return [
            'version'              => 5,
            'generated_at'         => now()->toIso8601String(),
            'school_id'            => $school->id,
            'school_name'          => $school->name,
            'database'             => $dbName,
            'php_version'          => PHP_VERSION,
            'laravel_version'      => app()->version(),
            'tables' => [
                'tenant'             => $tenantTables,
                'dependent'          => $allDependentTables,
                'belongs_to_parents' => array_keys($this->belongsToParents),
                'global'             => $globalTables,
            ],
            'dependent_table_map'    => $this->resolvedDependentScope,
            'belongs_to_parent_ids'  => array_map(fn($ids) => array_values($ids), $this->belongsToParents),
            'schemas'                => $tableSchemas,
        ];
    }

    private function formatRowValues(array $row): string
    {
        $pdo = DB::connection()->getPdo();
        $parts = [];
        foreach ($row as $value) {
            if ($value === null) {
                $parts[] = 'NULL';
            } elseif (is_int($value) || is_float($value)) {
                $parts[] = (string)$value;
            } else {
                $parts[] = $pdo->quote((string)$value);
            }
        }
        return implode(', ', $parts);
    }

    private function extractFilePathsFromStream($stream): array
    {
        $pattern = "/'([a-zA-Z0-9_\-\/]+\.(jpg|jpeg|png|gif|webp|pdf|doc|docx|xls|xlsx|csv|txt|zip))'/";
        $filePaths = [];
        while (!feof($stream)) {
            $line = fgets($stream);
            if ($line && preg_match_all($pattern, $line, $matches)) {
                foreach ($matches[1] as $path) {
                    $filePaths[$path] = true;
                }
            }
        }
        return array_keys($filePaths);
    }

    /**
     * Replicate the freshly-created backup zip to the school's own off-site
     * destinations. Best-effort: nothing here may break the local backup.
     */
    protected function replicateOffsite(School $school, string $fullPathToZip): void
    {
        try {
            $results = app(\App\Services\Backup\OffsiteBackupService::class)
                ->pushForSchool($school, $fullPathToZip);

            if (empty($results)) {
                $this->line('-> Off-site: no destinations configured.');
                return;
            }

            foreach ($results as $r) {
                $label = "{$r['label']} ({$r['driver']})";
                match ($r['status']) {
                    'success' => $this->info("-> Off-site OK: {$label}"),
                    'skipped' => $this->warn("-> Off-site skipped: {$label} — {$r['message']}"),
                    default   => $this->error("-> Off-site FAILED: {$label} — {$r['message']}"),
                };
            }
        } catch (\Throwable $e) {
            $this->warn('-> Off-site replication error (non-critical): ' . $e->getMessage());
            Log::error("Off-site replication failed for school #{$school->id}", ['exception' => $e]);
        }
    }

    protected function sendBackupNotification(School $school, string $fullPath, array $summaryData): void
    {
        $downloadUrl = URL::temporarySignedRoute(
            'backups.download',
            now()->addDay(),
            ['school_id' => $school->id, 'filename' => basename($fullPath)]
        );
        try {
            Mail::to($school->email)->send(new SchoolBackupNotification($school, $downloadUrl, $summaryData));
            $this->info("-> Email sent to: {$school->email}");
        } catch (\Exception $e) {
            $this->error('-> Email failed: ' . $e->getMessage());
        }
    }
}

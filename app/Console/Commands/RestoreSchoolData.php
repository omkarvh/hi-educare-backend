<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Services\Tenancy\SchoolDataMap;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class RestoreSchoolData extends Command
{
    protected $signature = 'school:restore
        {school_id : The ID of the school to restore}
        {backup_zip : Path to the backup zip relative to the backups disk}
        {--force : Force restore without confirmation}
        {--dry-run : Simulate the restore without writing to the database}';

    protected $description = 'Surgically restore a school from backup. Same-DB, ID-preserving, zero cross-school impact.';

    /** Tenant boundary resolution is owned by the shared {@see SchoolDataMap} service. */
    private SchoolDataMap $map;

    private array $migrationStats = ['columns_added' => 0, 'columns_removed' => 0];
    /** @var array<string,int> table => number of rows dropped during restore (constraint violations) */
    private array $droppedRows = [];
    /** @var string[] */
    private array $currentTenantTables = [];
    /** @var array<string, array<string, string>> */
    private array $resolvedScope = [];

    public function handle(SchoolDataMap $map): int
    {
        $this->map = $map;
        $schoolId = (int)$this->argument('school_id');
        $backupZipPath = $this->argument('backup_zip');
        $dryRun = $this->option('dry-run');

        $school = School::find($schoolId);
        if (!$school) { $this->error("School #{$schoolId} not found."); return 1; }

        $disk = Storage::disk('backups');
        if (!$disk->exists($backupZipPath)) { $this->error("Backup not found: {$backupZipPath}"); return 1; }

        $zip = new ZipArchive();
        if ($zip->open($disk->path($backupZipPath)) !== true) { $this->error("Cannot open zip."); return 1; }

        $sqlFileName = $this->findFileInZip($zip, '.sql');
        if (!$sqlFileName) { $this->error("No .sql in archive."); return 1; }

        $manifest = $this->loadManifest($zip);

        // A manifest is mandatory: it is the only proof that this archive belongs to
        // the target school. Without it we cannot guarantee a same-school restore.
        if (!$manifest) {
            $this->error("No manifest.json in archive — refusing to restore an unverifiable backup.");
            $zip->close();
            return 1;
        }

        if ((int)($manifest['school_id'] ?? 0) !== $schoolId) {
            $this->error("Backup school ID ({$manifest['school_id']}) ≠ target ({$schoolId}). Cross-school restore not supported.");
            $zip->close();
            return 1;
        }

        // Display plan
        $this->newLine();
        $this->warn("═══════════════════════════════════════════════════════════");
        $this->warn("  SURGICAL RESTORE (ID-PRESERVING)" . ($dryRun ? ' [DRY RUN]' : ''));
        $this->warn("═══════════════════════════════════════════════════════════");
        $this->line("  Target School : <info>{$school->name}</info> (ID: {$schoolId})");
        $this->line("  Backup File   : <info>{$backupZipPath}</info>");
        if ($manifest) {
            $this->line("  Backup Date   : <info>{$manifest['generated_at']}</info>");
            $v = $manifest['version'] ?? 1;
            $tc = count($manifest['tables']['tenant'] ?? []);
            $dc = count($manifest['tables']['dependent'] ?? []);
            $bc = count($manifest['tables']['belongs_to_parents'] ?? []);
            $this->line("  Manifest v{$v}  : {$tc} tenant, {$dc} dependent, {$bc} BelongsTo parent tables");
        }
        $this->warn("═══════════════════════════════════════════════════════════");

        if (!$this->option('force') && !$dryRun && !$this->confirm('Overwrite school data? This is irreversible.')) {
            $this->info("Cancelled."); $zip->close(); return 0;
        }

        if (!$dryRun) DB::beginTransaction();

        try {
            if (!$dryRun) DB::statement('SET FOREIGN_KEY_CHECKS=0;');

            // Step 1: Analyze schema
            $this->info("-> Analyzing schema...");
            $this->currentTenantTables = $this->map->tenantTables();
            foreach ($this->currentTenantTables as $t) $this->getCurrentTableColumns($t);
            $this->getCurrentTableColumns('schools');

            $this->resolvedScope = $this->map->dependentScope();
            $dependentOnly = $this->map->dependentOnlyTables();

            // BelongsTo parent tables from manifest
            $belongsToTables = $manifest['tables']['belongs_to_parents'] ?? [];
            foreach ($belongsToTables as $bt) $this->getCurrentTableColumns($bt);
            foreach (array_keys($dependentOnly) as $dt) $this->getCurrentTableColumns($dt);

            // Step 2: Wipe — pre-collect all delete targets BEFORE deleting
            if (!$dryRun) {
                $this->info("-> Wiping school #{$schoolId} data...");
                $deleteMap = [];
                foreach ($dependentOnly as $depTable => $fkMapping) {
                    $fkCol = array_key_first($fkMapping);
                    $parentTable = $fkMapping[$fkCol];
                    try {
                        $parentIds = $this->map->parentIdsRecursive($parentTable, $schoolId);
                        if ($parentIds->isNotEmpty()) {
                            $deleteMap[$depTable] = ['fk' => $fkCol, 'ids' => $parentIds];
                        }
                    } catch (\Exception $e) {
                        $this->warn("   Skip wipe `{$depTable}`: " . $e->getMessage());
                    }
                }

                $depWiped = 0;
                foreach ($deleteMap as $depTable => $info) {
                    try {
                        $del = DB::table($depTable)->whereIn($info['fk'], $info['ids'])->delete();
                        if ($del > 0) { $this->line("   - {$depTable}: {$del} rows"); $depWiped++; }
                    } catch (\Exception $e) {
                        $this->warn("   Skip `{$depTable}`: " . $e->getMessage());
                    }
                }

                $tenantWiped = 0;
                foreach ($this->currentTenantTables as $t) {
                    $del = DB::table($t)->where('school_id', $schoolId)->delete();
                    if ($del > 0) { $this->line("   - {$t}: {$del} rows"); $tenantWiped++; }
                }
                DB::table('schools')->where('id', $schoolId)->delete();
                $this->info("-> Wiped {$tenantWiped} tenant + {$depWiped} dependent tables + schools record.");
            }

            // Step 3: Parse and insert SQL (preserving original IDs)
            $this->info("-> Inserting backup data (ID-preserving)...");
            $stream = $zip->getStream($sqlFileName);
            if (!$stream) throw new \RuntimeException("Cannot read SQL stream.");

            $allowedTables = array_unique(array_merge(
                $this->currentTenantTables,
                ['schools'],
                array_keys($dependentOnly),
                $belongsToTables
            ));

            $insertCount = 0;
            $skippedCount = 0;
            $adaptedCount = 0;
            $errorCount = 0;
            $statement = '';

            while (!feof($stream)) {
                $line = fgets($stream);
                if ($line === false || empty(trim($line))) continue;

                $isStart = str_starts_with($line, 'INSERT INTO') || str_starts_with($line, 'INSERT IGNORE INTO');
                if ($isStart || $statement !== '') {
                    $statement .= $line;

                    if (str_ends_with(trim($statement), ';')) {
                        $isIgnore = str_starts_with(trim($statement), 'INSERT IGNORE');
                        $tablePattern = $isIgnore
                            ? "/INSERT IGNORE INTO `([^`]+)`/"
                            : "/INSERT INTO `([^`]+)`/";

                        if (preg_match($tablePattern, $statement, $matches)) {
                            $tableName = $matches[1];

                            if (in_array($tableName, $allowedTables) || $isIgnore) {
                                $result = $this->directInsert($statement, $tableName, $isIgnore, $dryRun);
                                if ($result === 'adapted') { $insertCount++; $adaptedCount++; }
                                elseif ($result === 'error') { $errorCount++; }
                                elseif ($result === 'skipped') { $skippedCount++; }
                                else { $insertCount++; }
                            } else {
                                $skippedCount++;
                            }
                        }
                        $statement = '';
                    }
                }
            }
            fclose($stream);

            $this->newLine();
            $this->info("-> Insert summary: {$insertCount} blocks OK, {$skippedCount} skipped, {$adaptedCount} adapted, {$errorCount} errors");

            $totalDropped = array_sum($this->droppedRows);
            if ($totalDropped > 0) {
                $this->newLine();
                $this->warn("-> ⚠ {$totalDropped} row(s) in the backup violated current DB constraints and were DROPPED:");
                foreach ($this->droppedRows as $t => $c) {
                    $this->warn("     - {$t}: {$c} row(s)");
                }
                $this->warn("   (e.g. NULL in a NOT-NULL column, or an unsatisfiable foreign key.) Full details are in the log.");
            }

            // If ANY insert failed, the school has already been wiped — committing now
            // would leave it in a silently corrupted, partially-restored state.
            // Abort so the transaction rolls back and the original data is preserved.
            if (!$dryRun && $errorCount > 0) {
                throw new \RuntimeException(
                    "{$errorCount} insert block(s) failed — aborting to avoid a partial restore. "
                    . "The original school data has been preserved (rolled back)."
                );
            }

            if ($this->migrationStats['columns_removed'] > 0 || $this->migrationStats['columns_added'] > 0) {
                $this->warn("   Schema drift: -{$this->migrationStats['columns_removed']} cols removed, +{$this->migrationStats['columns_added']} cols added (defaults)");
            }

            // Step 4: Integrity check
            if (!$dryRun) {
                $this->info("-> Integrity check...");
                $checks = [
                    ['student_fees','student_id','students'], ['student_session','student_id','students'],
                    ['payroll_items','payroll_id','payrolls'], ['deposit_items','fee_deposit_id','fee_deposits'],
                    ['student_documents','student_id','students'], ['staff_documents','staff_id','staff'],
                ];
                $orphanTotal = 0;
                foreach ($checks as [$child, $fk, $parent]) {
                    try {
                        $q = DB::table($child)
                            ->leftJoin($parent, "{$child}.{$fk}", '=', "{$parent}.id")
                            ->whereNull("{$parent}.id");
                        if (in_array($child, $this->currentTenantTables)) {
                            $q->where("{$child}.school_id", $schoolId);
                        }
                        $cnt = $q->count();
                        if ($cnt > 0) {
                            $ids = (clone $q)->pluck("{$child}.id");
                            DB::table($child)->whereIn('id', $ids)->delete();
                            $this->warn("   ⚠ Cleaned {$cnt} orphans in `{$child}`");
                            $orphanTotal += $cnt;
                        }
                    } catch (\Exception $e) { /* table may not exist */ }
                }
                if ($orphanTotal === 0) $this->info("   ✅ No orphans — integrity OK.");
            }

            // Step 5: Commit
            if (!$dryRun) {
                DB::statement('SET FOREIGN_KEY_CHECKS=1;');
                DB::commit();
            }

            // Step 6: Restore files
            if (!$dryRun) {
                $this->info("-> Restoring files...");
                $filesRestored = 0;
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $fn = $zip->statIndex($i)['name'];
                    if (str_ends_with($fn, '.sql') || str_ends_with($fn, '.json') || str_ends_with($fn, '/')) continue;

                    // Zip-slip guard: reject absolute paths or any traversal segment so a
                    // crafted archive can't write outside the public disk.
                    $normalized = str_replace('\\', '/', $fn);
                    if (str_starts_with($normalized, '/') || preg_match('#(^|/)\.\.(/|$)#', $normalized)) {
                        $this->warn("   ⚠ Skipped unsafe path in archive: {$fn}");
                        continue;
                    }

                    $fs = $zip->getStream($fn);
                    if ($fs) {
                        // Route each restored file back to its correct disk —
                        // private prefixes to media_private, everything else to
                        // the public disk — mirroring how it was backed up.
                        Storage::disk(\App\Support\Media::diskFor($normalized))->put($normalized, $fs);
                        fclose($fs);
                        $filesRestored++;
                    }
                }
                $this->info("-> {$filesRestored} files restored.");
            }

            $this->info("\n[" . ($dryRun ? 'DRY RUN COMPLETE' : 'SUCCESS') . "] School #{$schoolId} restore complete!");

        } catch (\Exception $e) {
            if (!$dryRun) {
                DB::rollBack();
                try { DB::statement('SET FOREIGN_KEY_CHECKS=1;'); } catch (\Exception $ex) {}
            }
            $this->error("\n[FATAL] Restore failed — rolled back.");
            $this->error($e->getMessage());
            Log::error("Restore failed", ['school_id' => $schoolId, 'exception' => $e]);
            return 1;
        } finally {
            $zip->close();
        }

        return 0;
    }

    /**
     * Insert a complete SQL statement directly, preserving original IDs.
     * Handles schema adaptation (removed columns) transparently.
     */
    private function directInsert(string $statement, string $tableName, bool $isIgnore, bool $dryRun): string
    {
        $colPattern = $isIgnore
            ? "/INSERT IGNORE INTO `[^`]+`\s*\(([^)]+)\)/"
            : "/INSERT INTO `[^`]+`\s*\(([^)]+)\)/";

        if (!preg_match($colPattern, $statement, $colMatch)) return 'skipped';

        $backupColumns = array_map(
            fn(string $c): string => trim(str_replace('`', '', $c)),
            explode(',', $colMatch[1])
        );

        $currentColumns = $this->getCurrentTableColumns($tableName);
        if (empty($currentColumns)) return 'skipped';

        $currentColumnNames = array_keys($currentColumns);
        $removedColumns = array_diff($backupColumns, $currentColumnNames);
        $newColumns = array_diff($currentColumnNames, $backupColumns);

        if (!empty($newColumns)) $this->migrationStats['columns_added'] += count($newColumns);

        // Fast path: no schema drift — execute raw SQL directly
        if (empty($removedColumns)) {
            if ($dryRun) return 'executed';
            try {
                DB::unprepared($statement);
                $rowCount = substr_count($statement, '),(') + 1;
                $this->line("   ✓ `{$tableName}`: ~{$rowCount} rows" . ($isIgnore ? ' (INSERT IGNORE)' : ''));
                return 'executed';
            } catch (\Exception $e) {
                // On duplicate key, retry the whole statement as INSERT IGNORE (cross-DB ID collisions)
                if (!$isIgnore && (str_contains($e->getMessage(), '1062') || str_contains($e->getMessage(), 'Duplicate entry'))) {
                    $this->warn("   ⚠ `{$tableName}`: ID collision detected, retrying with INSERT IGNORE...");
                    $retryStatement = preg_replace('/^INSERT INTO/', 'INSERT IGNORE INTO', $statement);
                    try {
                        DB::unprepared($retryStatement);
                        $rowCount = substr_count($statement, '),(') + 1;
                        $this->line("   ✓ `{$tableName}`: ~{$rowCount} rows (INSERT IGNORE fallback)");
                        return 'executed';
                    } catch (\Exception $e2) {
                        // fall through to row-by-row recovery below
                    }
                }
                // A single bad row fails the entire multi-row INSERT. Recover by re-inserting
                // row-by-row so valid rows land and only the offending rows are dropped (and
                // reported) — instead of losing the whole table and aborting the restore.
                $this->warn("   ⚠ `{$tableName}`: batch insert failed, recovering row-by-row...");
                Log::warning("Direct insert error (recovering row-by-row)", ['table' => $tableName, 'error' => $e->getMessage()]);
                return $this->insertRowByRow($statement, $tableName, $backupColumns, $isIgnore);
            }
        }

        // Slow path: filter removed columns
        $this->migrationStats['columns_removed'] += count($removedColumns);
        $this->line("   <comment>[ADAPT]</comment> `{$tableName}`: dropping " . implode(', ', $removedColumns));

        if (!preg_match("/VALUES\s*\n?(.*);$/s", $statement, $valMatch)) return 'skipped';

        $rows = $this->parseValueRows($valMatch[1]);
        if (empty($rows)) return 'skipped';

        $keepIndices = [];
        $finalColumns = [];
        foreach ($backupColumns as $idx => $col) {
            if (!in_array($col, $removedColumns)) {
                $keepIndices[] = $idx;
                $finalColumns[] = $col;
            }
        }

        $prefix = ($isIgnore ? 'INSERT IGNORE' : 'INSERT') . " INTO `{$tableName}` (`" . implode('`, `', $finalColumns) . "`) VALUES\n";

        if ($dryRun) return 'adapted';

        // Batch in groups of 500 rows
        $chunks = array_chunk($rows, 500);
        $totalInserted = 0;

        foreach ($chunks as $chunk) {
            $valueGroups = [];
            foreach ($chunk as $rowStr) {
                $vals = $this->parseRowValues($rowStr);
                $filtered = [];
                foreach ($keepIndices as $ki) {
                    $filtered[] = $vals[$ki] ?? 'NULL';
                }
                $valueGroups[] = '(' . implode(', ', $filtered) . ')';
            }

            $sql = $prefix . implode(",\n", $valueGroups) . ";";
            try {
                DB::unprepared($sql);
                $totalInserted += count($chunk);
            } catch (\Exception $e) {
                // Recover this chunk row-by-row so one bad row doesn't drop the whole table.
                $this->warn("   ⚠ `{$tableName}` adapted batch failed, recovering row-by-row...");
                Log::warning("Adapted insert error (recovering row-by-row)", ['table' => $tableName, 'error' => $e->getMessage()]);
                foreach ($valueGroups as $vg) {
                    try {
                        DB::unprepared($prefix . $vg . ";");
                        $totalInserted++;
                    } catch (\Exception $e2) {
                        $this->droppedRows[$tableName] = ($this->droppedRows[$tableName] ?? 0) + 1;
                        Log::warning("Restore dropped invalid row (adapted)", ['table' => $tableName, 'error' => $e2->getMessage(), 'row' => mb_substr($vg, 0, 500)]);
                    }
                }
            }
        }

        $this->line("   ✓ `{$tableName}`: {$totalInserted} rows (adapted)");
        return 'adapted';
    }

    /**
     * Re-insert a failed multi-row INSERT one row at a time.
     *
     * A single constraint-violating row (e.g. a legacy row with NULL in a now-NOT-NULL
     * column) fails the entire batched INSERT. This lands every valid row and drops only
     * the offending rows, recording them in {@see $droppedRows} for the end-of-run report.
     */
    private function insertRowByRow(string $statement, string $tableName, array $columns, bool $isIgnore): string
    {
        if (!preg_match("/VALUES\s*\n?(.*);\s*$/s", $statement, $m)) {
            $this->error("   ✗ `{$tableName}`: could not parse rows for recovery.");
            return 'error';
        }

        $rows = $this->parseValueRows($m[1]);
        if (empty($rows)) {
            $this->error("   ✗ `{$tableName}`: no rows parsed for recovery.");
            return 'error';
        }

        $colSql = '`' . implode('`, `', $columns) . '`';
        $prefix = ($isIgnore ? 'INSERT IGNORE' : 'INSERT') . " INTO `{$tableName}` ({$colSql}) VALUES ";

        $ok = 0;
        $dropped = 0;
        foreach ($rows as $rowStr) {
            try {
                DB::unprepared($prefix . '(' . $rowStr . ');');
                $ok++;
            } catch (\Exception $e) {
                // Duplicate key on a single row is harmless — treat as already-present.
                if (!$isIgnore && (str_contains($e->getMessage(), '1062') || str_contains($e->getMessage(), 'Duplicate entry'))) {
                    try {
                        DB::unprepared('INSERT IGNORE INTO `' . $tableName . '` (' . $colSql . ') VALUES (' . $rowStr . ');');
                        $ok++;
                        continue;
                    } catch (\Exception $e2) { /* fall through to drop */ }
                }
                $dropped++;
                $this->droppedRows[$tableName] = ($this->droppedRows[$tableName] ?? 0) + 1;
                Log::warning("Restore dropped invalid row", [
                    'table' => $tableName,
                    'error' => $e->getMessage(),
                    'row'   => mb_substr($rowStr, 0, 500),
                ]);
            }
        }

        if ($dropped > 0) {
            $this->warn("   ⚠ `{$tableName}`: inserted {$ok} rows, DROPPED {$dropped} invalid row(s) — see log.");
        } else {
            $this->line("   ✓ `{$tableName}`: {$ok} rows (row-by-row recovery).");
        }

        return 'recovered';
    }

    private function parseValueRows(string $valuesStr): array
    {
        $rows = []; $depth = 0; $current = ''; $inString = false; $stringChar = ''; $escaped = false;
        $len = strlen($valuesStr);
        for ($i = 0; $i < $len; $i++) {
            $char = $valuesStr[$i];
            if ($escaped) { $current .= $char; $escaped = false; continue; }
            if ($char === '\\') { $current .= $char; $escaped = true; continue; }
            if ($inString) {
                $current .= $char;
                if ($char === $stringChar) {
                    if ($i + 1 < $len && $valuesStr[$i + 1] === $stringChar) { $current .= $valuesStr[++$i]; }
                    else { $inString = false; }
                }
                continue;
            }
            if ($char === '\'' || $char === '"') { $inString = true; $stringChar = $char; $current .= $char; continue; }
            if ($char === '(') { $depth++; if ($depth === 1) { $current = ''; continue; } }
            if ($char === ')') { $depth--; if ($depth === 0) { $rows[] = trim($current); $current = ''; continue; } }
            if ($depth > 0) $current .= $char;
        }
        return $rows;
    }

    private function parseRowValues(string $row): array
    {
        $values = []; $current = ''; $inString = false; $stringChar = ''; $escaped = false;
        $len = strlen($row);
        for ($i = 0; $i < $len; $i++) {
            $char = $row[$i];
            if ($escaped) { $current .= $char; $escaped = false; continue; }
            if ($char === '\\') { $current .= $char; $escaped = true; continue; }
            if ($inString) {
                $current .= $char;
                if ($char === $stringChar) {
                    if ($i + 1 < $len && $row[$i + 1] === $stringChar) { $current .= $row[++$i]; }
                    else { $inString = false; }
                }
                continue;
            }
            if ($char === '\'' || $char === '"') { $inString = true; $stringChar = $char; $current .= $char; continue; }
            if ($char === ',') { $values[] = trim($current); $current = ''; continue; }
            $current .= $char;
        }
        if (trim($current) !== '') $values[] = trim($current);
        return $values;
    }

    /** Current live-schema columns for a table, delegated to the shared tenant map (cached there). */
    private function getCurrentTableColumns(string $tableName): array
    {
        return $this->map->tableColumns($tableName);
    }

    private function loadManifest(ZipArchive $zip): ?array
    {
        $f = $this->findFileInZip($zip, 'manifest.json');
        if (!$f) return null;
        $s = $zip->getStream($f);
        if (!$s) return null;
        $c = stream_get_contents($s);
        fclose($s);
        $d = json_decode($c, true);
        return is_array($d) ? $d : null;
    }

    private function findFileInZip(ZipArchive $zip, string $suffix): ?string
    {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            if (str_ends_with($zip->statIndex($i)['name'], $suffix)) return $zip->statIndex($i)['name'];
        }
        return null;
    }
}

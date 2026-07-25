<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use ZipArchive;

class ExtractSchoolFromDump extends Command
{
    protected $signature = 'school:extract-from-dump
        {sql_file : Absolute path to the full phpMyAdmin/mysqldump SQL file}
        {school_id : The school_id to extract data for}
        {--output= : Output zip file path (defaults to storage/app/backups/school-backups/school_X/extracted-YYYY-MM-DD.zip)}';

    protected $description = 'Extract a single school\'s data from a full phpMyAdmin SQL dump and package it as a restore-compatible backup ZIP. Use this when you only have a full dump (not a per-school backup).';

    /** @var array<string, int> Maps table_name => column_index of school_id in that table's INSERT column list */
    private array $schoolIdColumnIndex = [];

    /** @var array<string, array<string>> Maps table_name => [column_names] from CREATE TABLE parsing */
    private array $tableCreateColumns = [];

    /** @var array<string, string[]> Maps table_name => column list from INSERT statements */
    private array $insertColumns = [];

    public function handle(): int
    {
        $sqlFilePath = $this->argument('sql_file');
        $targetSchoolId = (int)$this->argument('school_id');

        if (!File::exists($sqlFilePath)) {
            $this->error("SQL file not found: {$sqlFilePath}");
            return 1;
        }

        if (!class_exists('ZipArchive')) {
            $this->error('FATAL: The ZipArchive PHP extension is required.');
            return 1;
        }

        $this->info("╔═══════════════════════════════════════════════════════╗");
        $this->info("║     SCHOOL DATA EXTRACTOR FROM FULL SQL DUMP         ║");
        $this->info("╚═══════════════════════════════════════════════════════╝");
        $this->line("  Source File   : <info>{$sqlFilePath}</info>");
        $this->line("  Target School : <info>#{$targetSchoolId}</info>");
        $this->line("  File Size     : <info>" . round(File::size($sqlFilePath) / 1024 / 1024, 2) . " MB</info>");

        // --- PASS 1: Scan CREATE TABLE statements to identify tenant tables ---
        $this->info("\n-> Pass 1: Scanning table schemas...");
        $tablesWithSchoolId = $this->scanSchemas($sqlFilePath);
        $this->line("   - Found " . count($tablesWithSchoolId) . " tenant tables (with school_id column).");

        // --- PASS 2: Extract INSERT data ---
        $this->info("-> Pass 2: Extracting school data...");
        $tempSqlFile = storage_path("app/backups/temp_extract_{$targetSchoolId}_" . time() . ".sql");
        $stats = $this->extractSchoolData($sqlFilePath, $targetSchoolId, $tablesWithSchoolId, $tempSqlFile);

        $this->line("   - Extracted {$stats['rows']} rows across {$stats['tables']} tables.");
        $this->line("   - Schools master record: " . ($stats['school_record'] ? '<info>YES</info>' : '<error>NOT FOUND</error>'));

        if ($stats['rows'] === 0 && !$stats['school_record']) {
            $this->error("No data found for school_id={$targetSchoolId} in the dump!");
            File::delete($tempSqlFile);
            return 1;
        }

        // --- BUILD MANIFEST ---
        $this->info("-> Building manifest...");
        $manifest = [
            'version' => 2,
            'generated_at' => now()->toIso8601String(),
            'school_id' => $targetSchoolId,
            'school_name' => 'Extracted from dump',
            'source_file' => basename($sqlFilePath),
            'extraction_method' => 'school:extract-from-dump',
            'tables' => [
                'tenant' => array_keys($tablesWithSchoolId),
                'global' => [],
            ],
            'schemas' => $stats['schemas'],
            'stats' => [
                'total_rows' => $stats['rows'],
                'total_tables' => $stats['tables'],
            ],
        ];

        $tempManifestFile = storage_path("app/backups/temp_manifest_{$targetSchoolId}_" . time() . ".json");
        File::put($tempManifestFile, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // --- CREATE ZIP ---
        $outputPath = $this->option('output');
        if (!$outputPath) {
            $dir = storage_path("app/backups/school-backups/school_{$targetSchoolId}");
            if (!File::isDirectory($dir)) {
                File::makeDirectory($dir, 0755, true);
            }
            $outputPath = "{$dir}/extracted-" . now()->format('Y-m-d-H-i-s') . ".zip";
        }

        $this->info("-> Creating backup ZIP...");
        $zip = new ZipArchive();
        if ($zip->open($outputPath, ZipArchive::CREATE) !== TRUE) {
            $this->error("Cannot create zip at: {$outputPath}");
            File::delete($tempSqlFile);
            File::delete($tempManifestFile);
            return 1;
        }

        $zip->addFile($tempSqlFile, 'database.sql');
        $zip->addFile($tempManifestFile, 'manifest.json');

        // Also try to extract any file paths and add them if they exist locally
        $sqlStream = fopen($tempSqlFile, 'r');
        $filePaths = $this->extractFilePathsFromStream($sqlStream);
        fclose($sqlStream);

        $filesAdded = 0;
        $publicDisk = \Illuminate\Support\Facades\Storage::disk('public');
        foreach ($filePaths as $filePath) {
            if ($publicDisk->exists($filePath)) {
                $zip->addFile($publicDisk->path($filePath), $filePath);
                $filesAdded++;
            }
        }

        $zip->close();

        // Cleanup
        File::delete($tempSqlFile);
        File::delete($tempManifestFile);

        $this->info("-> Added {$filesAdded} physical files to backup.");
        $this->info("\n[SUCCESS] Backup ZIP created at:");
        $this->line("  <info>{$outputPath}</info>");
        $this->newLine();
        $this->info("To restore this on any server, run:");

        // Calculate relative path for the command
        $backupsRoot = storage_path("app/backups/");
        $relativePath = str_replace($backupsRoot, '', str_replace('\\', '/', $outputPath));
        $this->line("  <comment>php artisan school:restore {$targetSchoolId} {$relativePath}</comment>");

        return 0;
    }

    /**
     * PASS 1: Scan CREATE TABLE statements to find tables with a school_id column.
     *
     * @return array<string, int> tableName => column_index_of_school_id
     */
    private function scanSchemas(string $sqlFilePath): array
    {
        $handle = fopen($sqlFilePath, 'r');
        if (!$handle) {
            throw new \RuntimeException("Cannot open SQL file: {$sqlFilePath}");
        }

        $tablesWithSchoolId = [];
        $inCreateTable = false;
        $currentTable = '';
        $columnIndex = 0;

        while (($line = fgets($handle)) !== false) {
            $trimmed = trim($line);

            // Detect CREATE TABLE
            if (preg_match('/CREATE TABLE(?:\s+IF NOT EXISTS)?\s+`([^`]+)`/i', $trimmed, $m)) {
                $inCreateTable = true;
                $currentTable = $m[1];
                $columnIndex = 0;
                $this->tableCreateColumns[$currentTable] = [];
                continue;
            }

            if ($inCreateTable) {
                // Detect column definition
                if (preg_match('/^\s*`([^`]+)`\s+/', $trimmed, $colMatch)) {
                    $colName = $colMatch[1];
                    $this->tableCreateColumns[$currentTable][] = $colName;

                    if ($colName === 'school_id') {
                        $tablesWithSchoolId[$currentTable] = $columnIndex;
                    }
                    $columnIndex++;
                }

                // End of CREATE TABLE
                if (str_starts_with($trimmed, ')')) {
                    $inCreateTable = false;
                }
            }
        }

        fclose($handle);
        return $tablesWithSchoolId;
    }

    /**
     * PASS 2: Extract INSERT statements for the target school.
     *
     * @return array{rows: int, tables: int, school_record: bool, schemas: array}
     */
    private function extractSchoolData(string $sqlFilePath, int $targetSchoolId, array $tablesWithSchoolId, string $outputFile): array
    {
        $handle = fopen($sqlFilePath, 'r');
        $output = fopen($outputFile, 'w');

        if (!$handle || !$output) {
            throw new \RuntimeException("Cannot open files for reading/writing.");
        }

        fwrite($output, "-- Extracted school data for school_id = {$targetSchoolId}\n");
        fwrite($output, "-- Source: " . basename($sqlFilePath) . "\n");
        fwrite($output, "-- Generated: " . now()->toIso8601String() . "\n\n");

        $stats = ['rows' => 0, 'tables' => 0, 'school_record' => false, 'schemas' => []];
        $tablesWritten = [];
        $statement = '';

        while (($line = fgets($handle)) !== false) {
            // Accumulate multi-line INSERT statements
            if (str_starts_with($line, 'INSERT INTO') || $statement !== '') {
                $statement .= $line;

                if (str_ends_with(trim($statement), ';')) {
                    $this->processInsertStatement($statement, $targetSchoolId, $tablesWithSchoolId, $output, $stats, $tablesWritten);
                    $statement = '';
                }
            }
        }

        $stats['tables'] = count($tablesWritten);

        // Build schemas from CREATE TABLE parsing
        foreach ($tablesWritten as $tableName => $true) {
            if (isset($this->tableCreateColumns[$tableName])) {
                $schemas = [];
                foreach ($this->tableCreateColumns[$tableName] as $colName) {
                    $schemas[$colName] = 'unknown'; // We don't have types from simple parsing
                }
                $stats['schemas'][$tableName] = $schemas;
            }
        }

        fclose($handle);
        fclose($output);

        return $stats;
    }

    /**
     * Process a single INSERT statement, extracting only rows for the target school.
     */
    private function processInsertStatement(
        string $statement,
        int $targetSchoolId,
        array $tablesWithSchoolId,
        $output,
        array &$stats,
        array &$tablesWritten
    ): void {
        // Extract table name
        if (!preg_match("/INSERT INTO `([^`]+)`/", $statement, $tableMatch)) {
            return;
        }
        $tableName = $tableMatch[1];

        // Handle `schools` table — filter by `id` (not school_id)
        if ($tableName === 'schools') {
            $this->extractSchoolsTableRows($statement, $targetSchoolId, $output, $stats, $tablesWritten);
            return;
        }

        // Skip if not a tenant table
        if (!isset($tablesWithSchoolId[$tableName])) {
            return;
        }

        // Determine the school_id column index in this INSERT's column list
        $schoolIdIndex = $this->resolveSchoolIdIndex($statement, $tableName, $tablesWithSchoolId[$tableName]);
        if ($schoolIdIndex === null) {
            return;
        }

        // Extract column list
        $columnList = $this->extractColumnList($statement);

        // Parse VALUES and filter rows
        if (!preg_match("/VALUES\s*\n?(.*);$/s", $statement, $valMatch)) {
            return;
        }

        $allRows = $this->parseValueRows($valMatch[1]);
        $filteredRows = [];

        foreach ($allRows as $rowStr) {
            $values = $this->parseRowValues($rowStr);
            if (isset($values[$schoolIdIndex])) {
                $val = trim($values[$schoolIdIndex], " '\"");
                if ((int)$val === $targetSchoolId) {
                    $filteredRows[] = '(' . $rowStr . ')';
                }
            }
        }

        if (empty($filteredRows)) {
            return;
        }

        // Write filtered INSERT
        fwrite($output, "\n-- Table: `{$tableName}` (" . count($filteredRows) . " rows)\n");
        fwrite($output, "INSERT INTO `{$tableName}` ({$columnList}) VALUES\n");
        fwrite($output, implode(",\n", $filteredRows) . ";\n");
        $this->line("   - `{$tableName}`: " . count($filteredRows) . " rows");

        $stats['rows'] += count($filteredRows);
        $tablesWritten[$tableName] = true;
    }

    /**
     * Extract rows from the `schools` table where id = targetSchoolId.
     */
    private function extractSchoolsTableRows(string $statement, int $targetSchoolId, $output, array &$stats, array &$tablesWritten): void
    {
        // Find the `id` column index
        $idIndex = $this->resolveColumnIndex($statement, 'schools', 'id');
        if ($idIndex === null) {
            return;
        }

        $columnList = $this->extractColumnList($statement);

        if (!preg_match("/VALUES\s*\n?(.*);$/s", $statement, $valMatch)) {
            return;
        }

        $allRows = $this->parseValueRows($valMatch[1]);
        $filteredRows = [];

        foreach ($allRows as $rowStr) {
            $values = $this->parseRowValues($rowStr);
            if (isset($values[$idIndex])) {
                $val = trim($values[$idIndex], " '\"");
                if ((int)$val === $targetSchoolId) {
                    $filteredRows[] = '(' . $rowStr . ')';
                }
            }
        }

        if (empty($filteredRows)) {
            return;
        }

        fwrite($output, "\n-- School Master Record\n");
        fwrite($output, "INSERT INTO `schools` ({$columnList}) VALUES\n");
        fwrite($output, implode(",\n", $filteredRows) . ";\n");
        $this->line("   - `schools`: master record found");

        $stats['school_record'] = true;
        $tablesWritten['schools'] = true;
    }

    /**
     * Resolve the school_id column index from the INSERT statement's column list.
     */
    private function resolveSchoolIdIndex(string $statement, string $tableName, int $fallbackIndex): ?int
    {
        return $this->resolveColumnIndex($statement, $tableName, 'school_id') ?? $fallbackIndex;
    }

    /**
     * Find a column's index in an INSERT statement's column list.
     */
    private function resolveColumnIndex(string $statement, string $tableName, string $columnName): ?int
    {
        $cacheKey = $tableName . '::' . $columnName;
        if (isset($this->schoolIdColumnIndex[$cacheKey])) {
            return $this->schoolIdColumnIndex[$cacheKey];
        }

        // Extract column list: INSERT INTO `table` (`col1`, `col2`, ...) VALUES
        if (preg_match("/INSERT INTO `[^`]+`\s*\((.+?)\)\s*VALUES/si", $statement, $match)) {
            $columns = array_map(function (string $col): string {
                return trim(str_replace('`', '', $col));
            }, explode(',', $match[1]));

            $index = array_search($columnName, $columns);
            if ($index !== false) {
                $this->schoolIdColumnIndex[$cacheKey] = (int)$index;
                return (int)$index;
            }
        }

        return null;
    }

    /**
     * Extract the raw column list string from an INSERT statement.
     */
    private function extractColumnList(string $statement): string
    {
        // Extract the column list between INSERT INTO `table` (...) VALUES
        // Returns just the inner content like: `col1`, `col2`, ...
        if (preg_match("/INSERT INTO `[^`]+`\s*\((.+?)\)\s*VALUES/si", $statement, $match)) {
            return trim($match[1]);
        }
        return '';
    }

    /**
     * Split a VALUES string into individual row strings (content between parentheses).
     *
     * @return string[]
     */
    private function parseValueRows(string $valuesStr): array
    {
        $rows = [];
        $depth = 0;
        $current = '';
        $inString = false;
        $stringChar = '';
        $escaped = false;
        $len = strlen($valuesStr);

        for ($i = 0; $i < $len; $i++) {
            $char = $valuesStr[$i];

            if ($escaped) {
                $current .= $char;
                $escaped = false;
                continue;
            }

            if ($char === '\\') {
                $current .= $char;
                $escaped = true;
                continue;
            }

            if ($inString) {
                $current .= $char;
                if ($char === $stringChar) {
                    if ($i + 1 < $len && $valuesStr[$i + 1] === $stringChar) {
                        $current .= $valuesStr[$i + 1];
                        $i++;
                    } else {
                        $inString = false;
                    }
                }
                continue;
            }

            if ($char === '\'' || $char === '"') {
                $inString = true;
                $stringChar = $char;
                $current .= $char;
                continue;
            }

            if ($char === '(') {
                $depth++;
                if ($depth === 1) {
                    $current = '';
                    continue;
                }
            }

            if ($char === ')') {
                $depth--;
                if ($depth === 0) {
                    $rows[] = trim($current);
                    $current = '';
                    continue;
                }
            }

            if ($depth > 0) {
                $current .= $char;
            }
        }

        return $rows;
    }

    /**
     * Parse a row's value string into individual SQL values.
     *
     * @return string[]
     */
    private function parseRowValues(string $row): array
    {
        $values = [];
        $current = '';
        $inString = false;
        $stringChar = '';
        $escaped = false;
        $len = strlen($row);

        for ($i = 0; $i < $len; $i++) {
            $char = $row[$i];

            if ($escaped) {
                $current .= $char;
                $escaped = false;
                continue;
            }

            if ($char === '\\') {
                $current .= $char;
                $escaped = true;
                continue;
            }

            if ($inString) {
                $current .= $char;
                if ($char === $stringChar) {
                    if ($i + 1 < $len && $row[$i + 1] === $stringChar) {
                        $current .= $row[$i + 1];
                        $i++;
                    } else {
                        $inString = false;
                    }
                }
                continue;
            }

            if ($char === '\'' || $char === '"') {
                $inString = true;
                $stringChar = $char;
                $current .= $char;
                continue;
            }

            if ($char === ',') {
                $values[] = trim($current);
                $current = '';
                continue;
            }

            $current .= $char;
        }

        if (trim($current) !== '') {
            $values[] = trim($current);
        }

        return $values;
    }

    /**
     * Extract file paths from SQL content stream.
     *
     * @return string[]
     */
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
}

<?php

declare(strict_types=1);

namespace App\Services\Backup;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Full-database dump & restore engine — pure PHP/PDO, no mysqldump binary.
 *
 * Built for shared hosting where shell access and mysqldump are unavailable
 * (the same constraint that shaped the per-school school:backup command).
 *
 * Dump format guarantees (relied on by restore()):
 *   - One SQL statement never contains a raw newline: string values are
 *     escaped with \n \r \0 \Z, binary column values are emitted as 0x… hex.
 *     A line ending in ";" therefore always terminates a statement.
 *   - Generated (VIRTUAL/STORED) columns are excluded from INSERTs.
 *   - The file ends with the completeness marker line "-- DUMP-COMPLETE".
 *     restore() refuses truncated files that lack it.
 *   - Output is gzip-compressed (.sql.gz) when zlib is available, plain .sql
 *     otherwise; restore() auto-detects by magic bytes.
 */
class DatabaseDumpService
{
    /** Rows fetched per SELECT chunk. */
    private const CHUNK_ROWS = 500;

    /** Flush an INSERT batch once its VALUES payload exceeds this many bytes (stays far below max_allowed_packet). */
    private const MAX_BATCH_BYTES = 1024 * 1024;

    public const COMPLETE_MARKER = '-- DUMP-COMPLETE';

    // =========================================================================
    //  Dump
    // =========================================================================

    /**
     * Dump the entire database (schema + data + views) to $targetPath.
     *
     * @param  string        $targetPath Absolute path, conventionally ending in .sql.gz
     * @param  callable|null $log        Optional fn(string $message) progress callback
     * @return array{tables: int, views: int, rows: int, bytes: int, path: string}
     */
    public function dump(string $targetPath, ?callable $log = null): array
    {
        $log ??= static function (string $m): void {};

        File::ensureDirectoryExists(dirname($targetPath));

        $writer = $this->openWriter($targetPath);
        $stats = ['tables' => 0, 'views' => 0, 'rows' => 0, 'bytes' => 0, 'path' => $targetPath];

        // Read TIMESTAMP columns in UTC to match the "SET time_zone='+00:00'"
        // the dump file replays on restore (mysqldump's --tz-utc behaviour);
        // otherwise every TIMESTAMP value shifts by the server's UTC offset.
        $originalTz = (string) (DB::selectOne('SELECT @@session.time_zone AS tz')->tz ?? 'SYSTEM');
        DB::statement("SET time_zone = '+00:00'");

        try {
            $dbName = DB::connection()->getDatabaseName();

            $this->write($writer, "-- Full database dump: {$dbName}\n");
            $this->write($writer, '-- Generated: ' . now()->toIso8601String() . "\n");
            $this->write($writer, "-- Engine: Pure PHP/PDO (DatabaseDumpService v1)\n\n");
            $this->write($writer, "SET NAMES utf8mb4;\n");
            $this->write($writer, "SET FOREIGN_KEY_CHECKS=0;\n");
            $this->write($writer, "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
            $this->write($writer, "SET time_zone='+00:00';\n\n");

            [$tables, $views] = $this->listTablesAndViews();
            $log('Found ' . count($tables) . ' tables, ' . count($views) . ' views');

            foreach ($tables as $table) {
                // Long-running loop on shared hosting: keep renewing the budget.
                set_time_limit(120);
                $rowCount = $this->dumpTable($writer, $table);
                $stats['tables']++;
                $stats['rows'] += $rowCount;
                if ($rowCount > 0) {
                    $log("{$table}: {$rowCount} rows");
                }
            }

            foreach ($views as $view) {
                $this->dumpView($writer, $view);
                $stats['views']++;
            }

            $this->write($writer, "\nSET FOREIGN_KEY_CHECKS=1;\n");
            $this->write($writer, self::COMPLETE_MARKER . "\n");
        } catch (\Throwable $e) {
            $this->closeWriter($writer);
            File::delete($targetPath); // never leave a half-written dump behind
            throw $e;
        } finally {
            try {
                DB::statement('SET time_zone = ?', [$originalTz]);
            } catch (\Throwable) {
                // Connection may already be gone; next request gets a fresh one.
            }
        }

        $this->closeWriter($writer);
        clearstatcache(true, $targetPath);
        $stats['bytes'] = (int) filesize($targetPath);

        $log('Dump complete: ' . $stats['tables'] . ' tables, ' . $stats['rows'] . ' rows, '
            . round($stats['bytes'] / 1024 / 1024, 1) . ' MB compressed');

        return $stats;
    }

    // =========================================================================
    //  Restore
    // =========================================================================

    /**
     * Restore a dump produced by dump() into the current database.
     *
     * Verifies the completeness marker in a first streaming pass before
     * executing anything, so a truncated file can never half-restore.
     *
     * @param  callable|null $log fn(string $message) progress callback
     * @return int Number of SQL statements executed
     */
    public function restore(string $dumpPath, ?callable $log = null): int
    {
        $log ??= static function (string $m): void {};

        if (!File::exists($dumpPath)) {
            throw new \RuntimeException("Dump file not found: {$dumpPath}");
        }

        if (!$this->dumpIsComplete($dumpPath)) {
            throw new \RuntimeException(
                'Dump file is incomplete (missing completeness marker) — refusing to restore a truncated backup.'
            );
        }
        $log('Dump verified complete — starting restore');

        $reader = $this->openReader($dumpPath);
        $executed = 0;
        $buffer = '';

        try {
            while (($line = $this->readLine($reader)) !== false) {
                $trimmed = rtrim($line);

                // Skip comments / blank lines outside a statement
                if ($buffer === '' && ($trimmed === '' || str_starts_with($trimmed, '--'))) {
                    continue;
                }

                $buffer .= $line;

                // Our dump never emits a raw newline inside a string literal,
                // so a line ending in ";" always terminates the statement.
                if (str_ends_with($trimmed, ';')) {
                    set_time_limit(120);
                    DB::unprepared($buffer);
                    $buffer = '';
                    $executed++;

                    if ($executed % 200 === 0) {
                        $log("… {$executed} statements executed");
                    }
                }
            }
        } finally {
            $this->closeReader($reader);
        }

        if (trim($buffer) !== '') {
            throw new \RuntimeException('Restore ended with an unterminated statement — dump may be corrupted.');
        }

        $log("Restore complete: {$executed} statements executed");

        return $executed;
    }

    // =========================================================================
    //  Sizing (for pre-flight disk checks)
    // =========================================================================

    /**
     * Estimated on-disk size of the database in bytes (data + indexes).
     */
    public function estimatedDatabaseBytes(): int
    {
        $row = DB::selectOne(
            'SELECT COALESCE(SUM(data_length + index_length), 0) AS total
             FROM information_schema.tables WHERE table_schema = DATABASE()'
        );

        return (int) ($row->total ?? 0);
    }

    // =========================================================================
    //  Table / view dumping
    // =========================================================================

    /**
     * @return array{0: list<string>, 1: list<string>} [$tables, $views]
     */
    private function listTablesAndViews(): array
    {
        $dbName = DB::connection()->getDatabaseName();
        $tables = [];
        $views = [];

        foreach (DB::select("SHOW FULL TABLES FROM `{$dbName}`") as $row) {
            $row = array_values((array) $row);
            [$name, $type] = [$row[0], $row[1] ?? 'BASE TABLE'];

            if (strcasecmp((string) $type, 'VIEW') === 0) {
                $views[] = $name;
            } else {
                $tables[] = $name;
            }
        }

        sort($tables);
        sort($views);

        return [$tables, $views];
    }

    /**
     * Dump one table: DROP + CREATE + chunked multi-row INSERTs.
     *
     * @param  array{0: mixed, 1: bool} $writer
     * @return int Rows written
     */
    private function dumpTable(array $writer, string $table): int
    {
        $create = DB::selectOne("SHOW CREATE TABLE `{$table}`");
        $createSql = ((array) $create)['Create Table'] ?? null;
        if ($createSql === null) {
            return 0;
        }

        $this->write($writer, "\n-- Table: `{$table}`\n");
        $this->write($writer, "DROP TABLE IF EXISTS `{$table}`;\n");
        // CREATE TABLE spans multiple lines but contains no data strings, so the
        // "line ends with ;" restore rule still holds at its final line.
        $this->write($writer, $createSql . ";\n");

        [$columns, $binaryColumns] = $this->describeColumns($table);
        if ($columns === []) {
            return 0;
        }

        $columnList = '`' . implode('`, `', $columns) . '`';
        $selectList = implode(', ', array_map(
            fn (string $c) => in_array($c, $binaryColumns, true) ? "HEX(`{$c}`) AS `{$c}`" : "`{$c}`",
            $columns
        ));

        $pdo = DB::connection()->getPdo();
        $written = 0;
        $offset = 0;
        $orderBy = $this->orderByClause($table, $columns);

        while (true) {
            $rows = DB::select(
                "SELECT {$selectList} FROM `{$table}`{$orderBy} LIMIT " . self::CHUNK_ROWS . " OFFSET {$offset}"
            );
            if ($rows === []) {
                break;
            }

            $batch = '';
            foreach ($rows as $row) {
                $values = '(' . $this->formatRow((array) $row, $binaryColumns, $pdo) . ')';

                if ($batch !== '' && strlen($batch) + strlen($values) > self::MAX_BATCH_BYTES) {
                    $this->write($writer, "INSERT INTO `{$table}` ({$columnList}) VALUES {$batch};\n");
                    $batch = '';
                }

                $batch .= ($batch === '' ? '' : ', ') . $values;
                $written++;
            }

            if ($batch !== '') {
                $this->write($writer, "INSERT INTO `{$table}` ({$columnList}) VALUES {$batch};\n");
            }

            $offset += self::CHUNK_ROWS;
        }

        return $written;
    }

    /**
     * @param array{0: mixed, 1: bool} $writer
     */
    private function dumpView(array $writer, string $view): void
    {
        $create = DB::selectOne("SHOW CREATE VIEW `{$view}`");
        $createSql = ((array) $create)['Create View'] ?? null;
        if ($createSql === null) {
            return;
        }

        // Strip the DEFINER clause: the definer user rarely exists on the
        // restore target (different cPanel account) and would fail the restore.
        $createSql = preg_replace('/DEFINER=`[^`]+`@`[^`]+`\s*/', '', $createSql) ?? $createSql;
        // Views never contain data strings with newlines; collapse to one line anyway.
        $createSql = str_replace(["\r\n", "\n", "\r"], ' ', $createSql);

        $this->write($writer, "\n-- View: `{$view}`\n");
        $this->write($writer, "DROP VIEW IF EXISTS `{$view}`;\n");
        $this->write($writer, $createSql . ";\n");
    }

    /**
     * Column metadata for a table: insertable columns and which are binary.
     *
     * Generated (VIRTUAL/STORED) columns are excluded — inserting into them
     * fails on restore.
     *
     * @return array{0: list<string>, 1: list<string>} [$columns, $binaryColumns]
     */
    private function describeColumns(string $table): array
    {
        $columns = [];
        $binary = [];

        foreach (DB::select("SHOW COLUMNS FROM `{$table}`") as $col) {
            $col = (array) $col;
            $extra = strtoupper((string) ($col['Extra'] ?? ''));
            // Exclude only true generated columns (VIRTUAL/STORED GENERATED).
            // MySQL 8 also reports "DEFAULT_GENERATED" for plain
            // DEFAULT CURRENT_TIMESTAMP columns — those hold real data and
            // MUST be dumped, or restore would reset them to the restore time.
            if (str_contains($extra, 'VIRTUAL GENERATED') || str_contains($extra, 'STORED GENERATED')) {
                continue;
            }

            $name = $col['Field'];
            $columns[] = $name;

            $type = strtolower((string) ($col['Type'] ?? ''));
            if (preg_match('/blob|binary|varbinary|bit\(/', $type)) {
                $binary[] = $name;
            }
        }

        return [$columns, $binary];
    }

    /**
     * Deterministic pagination order: PK columns when present, else no order.
     */
    private function orderByClause(string $table, array $columns): string
    {
        try {
            $pk = DB::select("SHOW KEYS FROM `{$table}` WHERE Key_name = 'PRIMARY'");
            $pkCols = array_map(fn ($k) => ((array) $k)['Column_name'], $pk);
            $pkCols = array_values(array_intersect($pkCols, $columns));
            if ($pkCols !== []) {
                return ' ORDER BY `' . implode('`, `', $pkCols) . '`';
            }
        } catch (\Throwable) {
            // Fall through — unordered offset pagination still visits every row
            // on a table that is not being written to (we dump inside maintenance
            // mode / a backup window).
        }

        return '';
    }

    /**
     * Format one row as a VALUES tuple. Binary columns arrive HEX()-ed from
     * the SELECT and are emitted as 0x… literals; strings get newline-safe
     * MySQL escaping so the whole statement stays on one line.
     *
     * @param list<string> $binaryColumns
     */
    private function formatRow(array $row, array $binaryColumns, \PDO $pdo): string
    {
        $parts = [];

        foreach ($row as $column => $value) {
            if ($value === null) {
                $parts[] = 'NULL';
            } elseif (in_array($column, $binaryColumns, true)) {
                $parts[] = $value === '' ? "''" : '0x' . $value;
            } elseif (is_int($value) || is_float($value)) {
                $parts[] = (string) $value;
            } else {
                $parts[] = "'" . $this->escapeString((string) $value) . "'";
            }
        }

        return implode(', ', $parts);
    }

    /**
     * MySQL string escaping that also encodes newlines, so no statement ever
     * spans a raw line break (the invariant restore() depends on).
     */
    private function escapeString(string $value): string
    {
        return strtr($value, [
            '\\' => '\\\\',
            "'" => "\\'",
            "\0" => '\\0',
            "\n" => '\\n',
            "\r" => '\\r',
            "\x1a" => '\\Z',
        ]);
    }

    // =========================================================================
    //  Gzip-or-plain stream helpers
    // =========================================================================

    /** @return array{0: mixed, 1: bool} handle + isGzip */
    private function openWriter(string $path): array
    {
        if (function_exists('gzopen')) {
            $h = gzopen($path, 'wb6');
            if ($h === false) {
                throw new \RuntimeException("Cannot open dump file for writing: {$path}");
            }

            return [$h, true];
        }

        $h = fopen($path, 'wb');
        if ($h === false) {
            throw new \RuntimeException("Cannot open dump file for writing: {$path}");
        }

        return [$h, false];
    }

    /** @param array{0: mixed, 1: bool} $writer */
    private function write(array $writer, string $data): void
    {
        [$h, $gz] = $writer;
        $result = $gz ? gzwrite($h, $data) : fwrite($h, $data);
        if ($result === false || $result === 0) {
            throw new \RuntimeException('Failed writing to dump file (disk full?).');
        }
    }

    /** @param array{0: mixed, 1: bool} $writer */
    private function closeWriter(array $writer): void
    {
        [$h, $gz] = $writer;
        $gz ? gzclose($h) : fclose($h);
    }

    /** @return array{0: mixed, 1: bool} handle + isGzip */
    private function openReader(string $path)
    {
        $isGzip = $this->isGzipFile($path);

        if ($isGzip) {
            if (!function_exists('gzopen')) {
                throw new \RuntimeException('zlib extension required to read a .gz dump.');
            }
            $h = gzopen($path, 'rb');
        } else {
            $h = fopen($path, 'rb');
        }

        if ($h === false) {
            throw new \RuntimeException("Cannot open dump file for reading: {$path}");
        }

        return [$h, $isGzip];
    }

    /** @param array{0: mixed, 1: bool} $reader */
    private function readLine(array $reader): string|false
    {
        [$h, $gz] = $reader;

        return $gz ? gzgets($h) : fgets($h);
    }

    /** @param array{0: mixed, 1: bool} $reader */
    private function closeReader(array $reader): void
    {
        [$h, $gz] = $reader;
        $gz ? gzclose($h) : fclose($h);
    }

    private function isGzipFile(string $path): bool
    {
        $h = fopen($path, 'rb');
        if ($h === false) {
            return false;
        }
        $magic = fread($h, 2);
        fclose($h);

        return $magic === "\x1f\x8b";
    }

    /**
     * Streaming scan for the completeness marker (gzip streams cannot seek to
     * the end cheaply, and dumps are read-once anyway).
     */
    private function dumpIsComplete(string $path): bool
    {
        $reader = $this->openReader($path);
        $lastLine = '';

        try {
            while (($line = $this->readLine($reader)) !== false) {
                $trimmed = trim($line);
                if ($trimmed !== '') {
                    $lastLine = $trimmed;
                }
            }
        } finally {
            $this->closeReader($reader);
        }

        return $lastLine === self::COMPLETE_MARKER;
    }
}

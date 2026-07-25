<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Live server + database vital signs (CPU / RAM / disk / PHP / MySQL footprint /
 * traffic capacity). Extracted from ServerStatusController so both the Server
 * Health page and any other surface can read the same numbers without
 * duplicating the (slow, information_schema-scanning) logic.
 *
 * The heavy probes are cached for 60s — information_schema scans and disk probes
 * are too slow to run on every page load of a large install.
 */
class ServerMetrics
{
    /**
     * Cached bundle of server + database stats used by the dashboards.
     *
     * @return array{serverStats: array<string,mixed>, dbStats: array<string,mixed>}
     */
    public function cachedBundle(): array
    {
        return Cache::remember('superadmin.server_status.metrics', 60, function () {
            return [
                'serverStats' => $this->serverStats(),
                'dbStats' => $this->databaseAnalytics(),
            ];
        });
    }

    /**
     * Basic server stats (disk, RAM, CPU load, PHP, extensions). Values that
     * cannot be measured on the host are returned as null / "Not measurable"
     * rather than a fake number (misleading figures become support tickets).
     *
     * @return array<string,mixed>
     */
    public function serverStats(): array
    {
        // 1. Disk Usage
        $diskTotal = disk_total_space(base_path());
        $diskFree = disk_free_space(base_path());
        $diskUsed = $diskTotal - $diskFree;
        $diskUsagePercent = ($diskTotal > 0) ? round(($diskUsed / $diskTotal) * 100) : 0;

        // 2. RAM Usage — null means "not measurable on this server".
        $memoryUsagePercent = null;
        $totalRamGB = null;

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'LIN' && @is_readable('/proc/meminfo')) {
            try {
                $meminfo = file_get_contents('/proc/meminfo');
                preg_match('/MemTotal:\s+(\d+)/', $meminfo, $total_matches);
                preg_match('/MemAvailable:\s+(\d+)/', $meminfo, $available_matches);

                if (isset($total_matches[1]) && isset($available_matches[1])) {
                    $memTotal = (float) $total_matches[1];
                    $memAvailable = (float) $available_matches[1];
                    $memUsed = $memTotal - $memAvailable;
                    $memoryUsagePercent = ($memTotal > 0) ? round(($memUsed / $memTotal) * 100) : null;
                    $totalRamGB = round($memTotal / 1024 / 1024, 1) . ' GB';
                }
            } catch (\Exception $e) { /* Ignore */ }
        } elseif (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $win = $this->windowsMemoryStats();
            if ($win !== null) {
                $memoryUsagePercent = $win['percent'];
                $totalRamGB = $win['total_gb'] . ' GB';
            }
        }

        // 3. CPU Load — sys_getloadavg() is a load average, not a percentage.
        $cpuLoad = null;
        if (function_exists('sys_getloadavg')) {
            $load = @sys_getloadavg();
            if (is_array($load) && isset($load[0])) {
                $cpuLoad = round($load[0], 2) . ' (1m avg)';
            }
        }

        // 4. Installed Extensions
        $extensions = get_loaded_extensions();
        sort($extensions);

        return [
            'diskUsage' => $diskUsagePercent,
            'diskTotal' => round($diskTotal / (1024 ** 3), 2) . ' GB',
            'diskUsed' => round($diskUsed / (1024 ** 3), 2) . ' GB',
            'memoryUsage' => $memoryUsagePercent,
            'totalRam' => $totalRamGB ?? 'N/A',
            'cpuLoad' => $cpuLoad ?? 'Not measurable',
            'phpVersion' => phpversion(),
            'extensions' => $extensions,
        ];
    }

    /**
     * RAM stats on Windows via CIM (dev machines / Windows hosting). Returns
     * null when shell access is unavailable — callers treat that as
     * "not measurable", not zero.
     *
     * @return array{percent: int, total_gb: float}|null
     */
    public function windowsMemoryStats(): ?array
    {
        if (!function_exists('shell_exec')) {
            return null;
        }

        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        if (in_array('shell_exec', $disabled, true)) {
            return null;
        }

        try {
            $json = @shell_exec('powershell -NoProfile -Command "Get-CimInstance Win32_OperatingSystem | Select-Object TotalVisibleMemorySize,FreePhysicalMemory | ConvertTo-Json"');
            $data = json_decode((string) $json, true);

            if (!is_array($data) || empty($data['TotalVisibleMemorySize'])) {
                return null;
            }

            $totalKb = (float) $data['TotalVisibleMemorySize'];
            $freeKb = (float) ($data['FreePhysicalMemory'] ?? 0);

            return [
                'percent' => (int) round((($totalKb - $freeKb) / $totalKb) * 100),
                'total_gb' => round($totalKb / 1024 / 1024, 1),
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Deep analytics from MySQL information_schema (size, rows, version).
     *
     * @return array<string,mixed>
     */
    public function databaseAnalytics(): array
    {
        try {
            $dbName = DB::connection()->getDatabaseName();

            $sizeQuery = DB::select("
                SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
                FROM information_schema.tables
                WHERE table_schema = ?
            ", [$dbName]);

            $rowsQuery = DB::select("
                SELECT SUM(table_rows) AS total_rows
                FROM information_schema.tables
                WHERE table_schema = ?
            ", [$dbName]);

            $versionResult = DB::select("SELECT VERSION() AS version");
            $version = $versionResult[0]->version ?? 'Unknown';

            return [
                'status' => 'online',
                'size_mb' => $sizeQuery[0]->size_mb ?? 0,
                'total_rows' => $rowsQuery[0]->total_rows ?? 0,
                'version' => $version,
                'name' => $dbName,
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'offline',
                'size_mb' => 0,
                'total_rows' => 0,
                'version' => 'N/A',
                'name' => 'Disconnected',
            ];
        }
    }

    /**
     * Estimated traffic ceilings from RAM (a theoretical guide, not a
     * guarantee). Returns ['available' => false] when RAM is not measurable.
     *
     * @param array<string,mixed> $serverStats
     * @return array<string,mixed>
     */
    public function capacityEstimates(array $serverStats): array
    {
        $mbPerRequest = 30; // heuristic: ~30MB RAM per heavy Laravel request

        $rawRam = (float) $serverStats['totalRam'];
        if ($rawRam <= 0) {
            return ['available' => false];
        }

        $totalRamMb = $rawRam * 1024;
        $availableRamForApp = max(0, $totalRamMb - 500); // fixed 500MB OS/DB/web baseline
        $maxSafeRps = round($availableRamForApp / $mbPerRequest);
        $maxConcurrentUsers = $maxSafeRps * 10; // ~1 click / 10s per user

        $currentRamUsage = (float) ($serverStats['memoryUsage'] ?? 0);
        $loadFactor = ($currentRamUsage > 85)
            ? 'Critical - System Struggling'
            : (($currentRamUsage > 60) ? 'Moderate Load' : 'Optimal Capacity');

        return [
            'available' => true,
            'total_ram_mb' => $totalRamMb,
            'max_rps' => $maxSafeRps,
            'max_concurrent_users' => $maxConcurrentUsers,
            'load_factor' => $loadFactor,
            'current_ram_percent' => $currentRamUsage,
            'free_ram_percent' => 100 - $currentRamUsage,
            'request_cost_mb' => $mbPerRequest,
        ];
    }

    /**
     * PHP upload limits + version info for the Software Updates page (the
     * chunked updater needs to size its chunks to the server's effective limit).
     *
     * @return array<string,mixed>
     */
    public function updaterInfo(): array
    {
        $parseSize = function (string $size): int {
            $size = trim($size);
            $unit = strtolower(substr($size, -1));
            $value = (int) $size;
            return match ($unit) {
                'g' => $value * 1024 * 1024 * 1024,
                'm' => $value * 1024 * 1024,
                'k' => $value * 1024,
                default => $value,
            };
        };

        $uploadMax = ini_get('upload_max_filesize') ?: '2M';
        $postMax = ini_get('post_max_size') ?: '8M';
        $maxExec = (int) ini_get('max_execution_time');
        $effectiveMax = min($parseSize($uploadMax), $parseSize($postMax));

        return [
            'upload_max_filesize' => $uploadMax,
            'post_max_size'       => $postMax,
            'max_execution_time'  => $maxExec,
            'effective_max_bytes' => $effectiveMax,
            'effective_max_mb'    => round($effectiveMax / 1024 / 1024, 1),
            'app_version'         => config('app.version', '1.0.0'),
            'zip_extension'       => extension_loaded('zip'),
        ];
    }
}

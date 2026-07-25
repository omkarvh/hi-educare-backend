<?php

namespace App\Console\Commands;

use App\Services\Storage\StorageAnalyzerService;
use Illuminate\Console\Command;

/**
 * Refreshes the cached storage-usage snapshot shown on the superadmin
 * Storage Center page. Runs on a schedule (see routes/console.php) and can be
 * invoked manually or via the page's "Rescan now" button.
 */
class ScanStorageUsage extends Command
{
    protected $signature = 'storage:scan';
    protected $description = 'Compute and cache the platform storage-usage snapshot (modules, file types, DB tables)';

    public function handle(StorageAnalyzerService $analyzer): int
    {
        $this->info('Scanning storage usage…');

        $snapshot = $analyzer->refresh();

        $this->info(sprintf(
            'Done. Media: %s across %d files · DB: %s · Disk used: %s%%%s',
            $this->human($snapshot['media_total'] ?? 0),
            $snapshot['media_files'] ?? 0,
            $this->human($snapshot['database']['total_bytes'] ?? 0),
            $snapshot['disk']['used_percent'] ?? 0,
            !empty($snapshot['truncated']) ? ' (partial — hit time budget)' : ''
        ));

        return self::SUCCESS;
    }

    private function human(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = min((int) floor(log($bytes, 1024)), count($units) - 1);

        return round($bytes / (1024 ** $i), 2) . ' ' . $units[$i];
    }
}

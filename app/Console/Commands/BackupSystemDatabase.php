<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Backup\DatabaseDumpService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class BackupSystemDatabase extends Command
{
    protected $signature = 'system:backup-database
        {--path= : Absolute target path for the dump (defaults to storage/app/backups/system/db-full-<timestamp>.sql.gz)}
        {--keep=7 : Delete system dumps in the default directory older than this many days (0 = keep all)}';

    protected $description = 'Create a full-database backup (all schools + global tables) using pure PHP/PDO — no mysqldump required.';

    public function handle(DatabaseDumpService $dumper): int
    {
        $path = (string) ($this->option('path')
            ?: storage_path('app/backups/system/db-full-' . now()->format('Y-m-d-H-i-s') . '.sql.gz'));

        $this->info('Starting full database dump...');

        try {
            $stats = $dumper->dump($path, fn (string $m) => $this->line('   ' . $m));
        } catch (\Throwable $e) {
            $this->error('Dump failed: ' . $e->getMessage());
            Log::error('system:backup-database failed', ['exception' => $e]);

            // A failed backup means no restore point — the superadmin must
            // know immediately, not on the next manual page visit.
            try {
                app(\App\Services\Alerts\AlertService::class)->send(
                    \App\Services\Alerts\AlertService::CATEGORY_HEALTH,
                    "🔴 <b>Database backup FAILED</b>\n"
                        . e(\Illuminate\Support\Str::limit($e->getMessage(), 300)) . "\n\n"
                        . '🔗 ' . url('/superadmin/backup-center'),
                    dedupKey: 'system-backup-failed',
                    dedupMinutes: 360
                );
            } catch (\Throwable $alertError) {
                Log::error('Backup failure alert failed: ' . $alertError->getMessage());
            }

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Backup saved: %s (%s tables, %s rows, %.1f MB)',
            $path,
            $stats['tables'],
            $stats['rows'],
            $stats['bytes'] / 1024 / 1024
        ));

        $this->pruneOldDumps((int) $this->option('keep'));

        return self::SUCCESS;
    }

    private function pruneOldDumps(int $keepDays): void
    {
        if ($keepDays <= 0) {
            return;
        }

        $dir = storage_path('app/backups/system');
        if (!is_dir($dir)) {
            return;
        }

        $cutoff = now()->subDays($keepDays)->getTimestamp();

        $candidates = array_merge(
            glob($dir . '/db-full-*.sql*') ?: [],
            glob($dir . '/files-*.zip') ?: []
        );

        foreach ($candidates as $file) {
            if (filemtime($file) < $cutoff) {
                @unlink($file);
                $this->line('   Pruned old backup: ' . basename($file));
            }
        }
    }
}

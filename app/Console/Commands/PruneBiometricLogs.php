<?php

namespace App\Console\Commands;

use App\Models\School\BiometricCommand;
use App\Models\School\BiometricLog;
use Illuminate\Console\Command;

/**
 * Keeps the raw biometric tables from growing without bound. Attendance itself
 * lives in student_attendances/staff_attendances (never touched here) — this
 * only trims the RAW device feed and finished command queue once they're old
 * enough to no longer be useful for debugging.
 *
 *   - biometric_logs: delete PROCESSED rows older than LOG_RETENTION_DAYS.
 *     Unprocessed rows are always kept (they still need processing).
 *   - biometric_commands: delete completed/failed rows older than CMD_RETENTION_DAYS.
 *     Pending/processing rows are always kept.
 *
 * Deletes in chunks so a huge backlog never locks the table.
 */
class PruneBiometricLogs extends Command
{
    protected $signature = 'biometric:prune-logs
        {--log-days=180 : Retention for processed raw logs}
        {--cmd-days=30 : Retention for completed/failed commands}';

    protected $description = 'Prune old processed biometric logs and finished device commands.';

    public function handle(): int
    {
        $logCutoff = now()->subDays((int) $this->option('log-days'));
        $cmdCutoff = now()->subDays((int) $this->option('cmd-days'));

        $logsDeleted = 0;
        do {
            $n = BiometricLog::where('is_processed', true)
                ->where('created_at', '<', $logCutoff)
                ->limit(2000)
                ->delete();
            $logsDeleted += $n;
        } while ($n > 0);

        $cmdsDeleted = 0;
        do {
            $n = BiometricCommand::whereIn('status', ['completed', 'failed'])
                ->where('created_at', '<', $cmdCutoff)
                ->limit(2000)
                ->delete();
            $cmdsDeleted += $n;
        } while ($n > 0);

        $this->info("Pruned {$logsDeleted} processed log(s) and {$cmdsDeleted} finished command(s).");

        return self::SUCCESS;
    }
}

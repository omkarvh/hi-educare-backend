<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use OwenIt\Auditing\Models\Audit;

class PruneAuditTrail extends Command
{
    protected $signature = 'audit:prune
                            {--days= : Override the retention period in days}
                            {--purge-noise : One-time cleanup of legacy junk rows (remember_token / dashboard_usage churn) regardless of age}';
    protected $description = 'Prune old records from the audit trail';

    /**
     * Delete in chunks so a years-old table never locks up in one giant DELETE.
     */
    private const CHUNK = 5000;

    public function handle()
    {
        $retentionDays = (int) ($this->option('days') ?: config('audit.retention_days', 90));

        $this->info("Pruning audit trail records older than {$retentionDays} days...");

        $cutoff = now()->subDays($retentionDays);
        $deleted = 0;
        do {
            $count = Audit::where('created_at', '<', $cutoff)->limit(self::CHUNK)->delete();
            $deleted += $count;
        } while ($count === self::CHUNK);

        $this->info("Done. Pruned {$deleted} records older than {$retentionDays} days.");

        // Legacy noise: before User::$auditExclude existed, every "remember me"
        // login logged the plaintext session token and every dashboard visit
        // logged a dashboard_usage JSON diff. New rows like this are no longer
        // written; this removes the ones already in the table (the tokens are
        // live credentials and should not wait out the retention window).
        if ($this->option('purge-noise')) {
            $this->info('Purging legacy noise rows (remember_token / dashboard_usage churn)...');
            $purged = 0;
            do {
                $count = Audit::where('auditable_type', \App\Models\User::class)
                    ->where(function ($q) {
                        $q->where('new_values', 'like', '%remember_token%')
                          ->orWhere('new_values', 'like', '%dashboard_usage%')
                          ->orWhere('new_values', 'like', '%dashboard_layout%');
                    })
                    ->limit(self::CHUNK)
                    ->delete();
                $purged += $count;
            } while ($count === self::CHUNK);

            $this->info("Done. Purged {$purged} legacy noise records.");

            // School audits that captured credentials (SMTP password, bot
            // tokens, API key, master OTP) before School::$auditExclude existed.
            $this->info('Purging legacy School audit rows containing credentials...');
            $purgedSchools = 0;
            do {
                $count = Audit::where('auditable_type', \App\Models\School::class)
                    ->where(function ($q) {
                        foreach (['mail_config', 'sms_config', 'whatsapp_config',
                                  'social_media_config', 'telegram_bot_token',
                                  'api_key', 'master_otp'] as $key) {
                            $q->orWhere('new_values', 'like', "%{$key}%")
                              ->orWhere('old_values', 'like', "%{$key}%");
                        }
                    })
                    ->limit(self::CHUNK)
                    ->delete();
                $purgedSchools += $count;
            } while ($count === self::CHUNK);

            $this->info("Done. Purged {$purgedSchools} legacy School credential records.");
        }

        return 0;
    }
}

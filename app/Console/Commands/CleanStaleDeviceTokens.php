<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\FcmDeviceToken;
use Carbon\Carbon;

class CleanStaleDeviceTokens extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'fcm:clean-stale-tokens {--days=30 : Number of days of inactivity before a inactive token is deleted}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up stale or inactive FCM device tokens';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $days = (int) $this->option('days');
        
        $this->info("Starting cleanup of FCM device tokens inactive for more than {$days} days...");

        $threshold = Carbon::now()->subDays($days);
        
        // Find tokens that are explicitly marked inactive AND haven't been updated recently.
        $deletedInactive = FcmDeviceToken::where('is_active', false)
            ->where('updated_at', '<', $threshold)
            ->delete();
            
        $this->info("Deleted {$deletedInactive} inactive tokens.");
        
        // Prune extremely old active tokens that haven't pinged the server in 120 days.
        $oldActiveThreshold = Carbon::now()->subDays(120);
        $deletedOld = FcmDeviceToken::where('is_active', true)
            ->where('updated_at', '<', $oldActiveThreshold)
            ->delete();
            
        $this->info("Deleted {$deletedOld} extremely old active tokens (120+ days).");

        $this->info("FCM device token cleanup completed successfully.");
    }
}

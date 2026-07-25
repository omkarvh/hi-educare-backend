<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\School;
use App\Models\Setting;
use App\Notifications\Subscription\SubscriptionStatusNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ProcessSubscriptionExpirations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'subscription:process-expirations';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Handle subscription reminders, expirations, and grace periods.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        Log::info("Starting Subscription Expiration Processing.");

        $reminderDays = array_map('trim', explode(',', Setting::where('key', 'sub_reminder_days')->value('value') ?? '7, 3, 1'));
        $gracePeriod = (int)(Setting::where('key', 'sub_grace_period_days')->value('value') ?? 3);

        $today = Carbon::today();

        // 1. Process Reminders (For schools that are still active)
        foreach ($reminderDays as $days) {
            $targetDate = $today->copy()->addDays((int)$days);
            $schools = School::where('status', 'active')
                ->whereDate('subscription_ends_at', $targetDate)
                ->get();

            foreach ($schools as $school) {
                try {
                    $school->notify(new SubscriptionStatusNotification($school, 'reminder', (int)$days));
                    $this->info("Sent {$days}-day reminder to {$school->name}");
                } catch (\Exception $e) {
                    Log::error("Failed to send subscription reminder to {$school->name}: " . $e->getMessage());
                }
            }
        }

        // 2. Process Expirations (Status: active -> expired) 
        // These are schools that reached their end date TODAY or EARLIER but are still marked 'active'.
        $expiredSchools = School::where('status', 'active')
            ->whereDate('subscription_ends_at', '<=', $today)
            ->get();

        foreach ($expiredSchools as $school) {
            $school->update(['status' => 'expired']);
            try {
                $school->notify(new SubscriptionStatusNotification($school, 'expired'));
                $this->warn("Marked {$school->name} as expired.");
            } catch (\Exception $e) {
                Log::error("Failed to send expiration notice to {$school->name}: " . $e->getMessage());
            }
        }

        // 3. Process Suspensions (Status: expired -> suspended)
        // These are schools that have been expired longer than the grace period.
        $suspensionDate = $today->copy()->subDays($gracePeriod);
        $suspendedSchools = School::where('status', 'expired')
            ->whereDate('subscription_ends_at', '<=', $suspensionDate)
            ->get();

        foreach ($suspendedSchools as $school) {
            $school->update(['status' => 'suspended']);
            try {
                $school->notify(new SubscriptionStatusNotification($school, 'suspended'));
                $this->error("Suspended {$school->name} after grace period.");
            } catch (\Exception $e) {
                Log::error("Failed to send suspension notice to {$school->name}: " . $e->getMessage());
            }
        }

        Log::info("Subscription Expiration Processing Completed.");
        return Command::SUCCESS;
    }
}

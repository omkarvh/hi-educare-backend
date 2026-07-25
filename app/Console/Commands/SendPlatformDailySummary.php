<?php

namespace App\Console\Commands;

use App\Models\School;
use App\Models\Setting;
use App\Models\SubscriptionOrder;
use App\Models\User;
use App\Models\FeeDeposit;
use App\Notifications\Telegram\PlatformDailySummaryNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SendPlatformDailySummary extends Command
{
    protected $signature = 'platform:daily-summary';
    protected $description = 'Send platform-wide daily summary to Superadmin via Telegram';

    public function handle(): int
    {
        try {
            $today = Carbon::today();

            // Check if superadmin Telegram is configured
            $config = app(\App\Services\TelegramService::class)->getSuperadminConfig();
            if (!$config['enabled']) {
                $this->info('Superadmin Telegram is not enabled. Skipping.');
                return self::SUCCESS;
            }

            // Get the currency symbol from platform settings
            $currencySymbol = platform_currency_symbol();

            // Gather platform-wide metrics
            $data = [
                'total_schools'       => School::count(),
                'active_schools'      => School::where('status', 'active')->count(),
                'expiring_schools'    => School::where('status', 'active')
                    ->whereBetween('subscription_ends_at', [$today, $today->copy()->addDays(7)])
                    ->count(),
                'locked_schools'      => School::where('status', 'locked')->count(),
                'new_registrations'   => School::whereDate('created_at', $today)->count(),
                'total_fee_revenue'   => FeeDeposit::whereDate('payment_date', $today)->sum('amount'),
                'active_users_today'  => User::whereDate('updated_at', $today)->count(),
                'total_students'      => DB::table('students')->count(),
                'new_orders'          => SubscriptionOrder::whereDate('created_at', $today)->count(),
                'subscription_revenue' => SubscriptionOrder::whereDate('created_at', $today)
                    ->where('status', 'completed')
                    ->sum('amount'),
                'currency_symbol'     => $currencySymbol,
            ];

            // Find a superadmin user to dispatch the notification through
            $superadmin = User::where('user_type', 'superadmin')->first();
            if (!$superadmin) {
                $this->error('No superadmin user found.');
                return self::FAILURE;
            }

            $superadmin->notify(new PlatformDailySummaryNotification($data));

            $this->info('Platform daily summary dispatched to Telegram.');
            return self::SUCCESS;
        } catch (\Throwable $e) {
            Log::error('platform:daily-summary failed: ' . $e->getMessage());
            $this->error('Failed: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}

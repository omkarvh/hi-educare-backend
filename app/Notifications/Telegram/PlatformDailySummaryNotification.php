<?php

namespace App\Notifications\Telegram;

use App\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class PlatformDailySummaryNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @var array<string, mixed> */
    protected array $data;

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return [TelegramChannel::class];
    }

    public function toTelegram(object $notifiable): string
    {
        $d = $this->data;

        return "📊 <b>Platform Daily Summary</b>\n"
            . "📅 " . now()->format('d M Y') . "\n\n"
            . "<b>Schools:</b>\n"
            . "🏫 Total: {$d['total_schools']}\n"
            . "✅ Active: {$d['active_schools']}\n"
            . "⚠️ Expiring (7d): {$d['expiring_schools']}\n"
            . "🔒 Locked: {$d['locked_schools']}\n\n"
            . "<b>Today's Activity:</b>\n"
            . "🆕 New Registrations: {$d['new_registrations']}\n"
            . "💰 Fee Revenue: {$d['currency_symbol']}" . number_format($d['total_fee_revenue'], 2) . "\n"
            . "👥 Active Users: {$d['active_users_today']}\n"
            . "🎓 Students Total: {$d['total_students']}\n\n"
            . "<b>Subscriptions:</b>\n"
            . "💳 New Orders: {$d['new_orders']}\n"
            . "💵 Subscription Revenue: {$d['currency_symbol']}" . number_format($d['subscription_revenue'], 2);
    }
}

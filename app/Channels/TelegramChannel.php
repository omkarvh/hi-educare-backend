<?php

namespace App\Channels;

use App\Models\School;
use App\Services\TelegramService;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class TelegramChannel
{
    public function __construct(
        protected TelegramService $telegram
    ) {}

    /**
     * Send the given notification via Telegram.
     * This method is completely fail-safe — it will never throw an exception
     * and will never interfere with other notification channels.
     */
    public function send(object $notifiable, Notification $notification): void
    {
        try {
            if (!method_exists($notification, 'toTelegram')) {
                return;
            }

            $message = $notification->toTelegram($notifiable);

            if (empty($message)) {
                return;
            }

            // Route based on notifiable type
            if ($notifiable instanceof School) {
                $this->telegram->sendToSchool($notifiable, $message);
            } elseif (method_exists($notifiable, 'routeNotificationForTelegram')) {
                $route = $notifiable->routeNotificationForTelegram($notification);

                if (is_array($route) && isset($route['token'], $route['chat_id'])) {
                    $this->telegram->sendMessage($route['token'], $route['chat_id'], $message);
                }
            }
        } catch (\Throwable $e) {
            // Absolutely never let Telegram failures propagate to other channels
            Log::error('TelegramChannel: Delivery failed silently.', [
                'error'       => $e->getMessage(),
                'notification' => get_class($notification),
                'notifiable'   => get_class($notifiable) . '#' . ($notifiable->id ?? '?'),
            ]);
        }
    }
}

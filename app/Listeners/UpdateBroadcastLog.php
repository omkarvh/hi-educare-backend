<?php

namespace App\Listeners;

use App\Notifications\ManualBroadcastNotification;
use App\Models\BroadcastLog;
use Illuminate\Notifications\Events\NotificationSent;

class UpdateBroadcastLog
{
    /**
     * Handle the event.
     */
    public function handle(NotificationSent $event): void
    {
        if ($event->notification instanceof ManualBroadcastNotification) {
            $broadcast = $event->notification->broadcast;
            $channel = $event->channel;

            $logChannel = 'mail';
            if (str_contains($channel, 'SmsChannel')) $logChannel = 'sms';
            if (str_contains($channel, 'WhatsAppChannel')) $logChannel = 'whatsapp';

            BroadcastLog::where('broadcast_id', $broadcast->id)
                ->where('user_id', $event->notifiable->id)
                ->where('channel', $logChannel)
                ->update([
                    'status' => ($logChannel === 'mail') ? 'sent' : 'delivered',
                    'delivered_at' => now(),
                ]);
        }
    }
}

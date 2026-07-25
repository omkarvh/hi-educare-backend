<?php

namespace App\Notifications\Comms;

use App\Models\CommsWallet;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Alerts a school admin that the Communication Wallet is low or a platform send was
 * blocked for want of balance. Mail-only by design — it must NOT route through the
 * SMS/WhatsApp channels it is warning about (that would loop / cost money).
 */
class CommsLowBalanceNotification extends Notification
{
    public function __construct(
        public CommsWallet $wallet,
        public bool $blocked = false
    ) {
    }

    /** @return array<int,string> */
    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $symbol = \App\Models\Setting::where('key', 'currency_symbol')->value('value') ?? '₹';
        $balance = $symbol . number_format((float) $this->wallet->balance, 2);

        $mail = (new MailMessage())
            ->subject($this->blocked ? 'Communication Wallet exhausted — sends blocked' : 'Communication Wallet running low');

        if ($this->blocked) {
            $mail->error()
                ->line("A platform WhatsApp/SMS message could not be sent because your Communication Wallet balance ({$balance}) is too low to cover it.")
                ->line('Top up to resume platform sending.');
        } else {
            $mail->line("Your Communication Wallet balance is now {$balance}, at or below your low-balance threshold.")
                ->line('Top up soon to avoid interrupted WhatsApp/SMS sending.');
        }

        return $mail->action('Top up wallet', route('school.comms.index'));
    }
}

<?php

namespace App\Notifications\Telegram;

use App\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use App\Models\User;

class LoginAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected User $loggedInUser;
    protected string $ipAddress;

    public function __construct(User $loggedInUser, string $ipAddress)
    {
        $this->loggedInUser = $loggedInUser;
        $this->ipAddress = $ipAddress;
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return [TelegramChannel::class];
    }

    public function toTelegram(object $notifiable): string
    {
        $time = now()->format('d M Y, h:i A');
        $name = $this->loggedInUser->name;
        $email = $this->loggedInUser->email;
        $type = ucfirst(str_replace('_', ' ', $this->loggedInUser->user_type));
        $school = $this->loggedInUser->school->name ?? 'Platform';

        return "🔑 <b>Login Alert</b>\n\n"
            . "👤 <b>User:</b> {$name}\n"
            . "📧 <b>Email:</b> {$email}\n"
            . "🏷 <b>Role:</b> {$type}\n"
            . "🏫 <b>School:</b> {$school}\n"
            . "🌐 <b>IP:</b> {$this->ipAddress}\n"
            . "🕐 <b>Time:</b> {$time}";
    }
}

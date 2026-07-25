<?php

namespace App\Listeners;

use App\Jobs\SendTelegramLoginAlert;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Log;

class SendLoginTelegramAlert
{
    /**
     * Handle the Login event.
     * Sends Telegram alerts for ALL logins:
     * 1. Always notifies the Superadmin (platform bot) — for full visibility.
     * 2. Also notifies the School bot (if school user and school bot is configured).
     *
     * This listener is intentionally synchronous but does NO network I/O: it only
     * reads the request (for the client IP) and builds the message, then hands the
     * actual Telegram API calls to a queued job (SendTelegramLoginAlert). That keeps
     * the login request fast even when Telegram is slow or completely down — the
     * blocking HTTP work runs on the queue worker, never inside the login flow.
     *
     * Note: request()->ip() must be read HERE, while we still have the HTTP request
     * context — it would be empty if read on the queue worker.
     */
    public function handle(Login $event): void
    {
        try {
            /** @var User $user */
            $user = $event->user;

            if (!($user instanceof User)) {
                return;
            }

            $ip = request()->ip() ?? 'Unknown';
            $time = now()->format('d M Y, h:i A');
            $name = $user->name;
            $email = $user->email;
            $type = ucfirst(str_replace('_', ' ', $user->user_type));
            $school = $user->school->name ?? 'Platform';

            $message = "🔑 <b>Login Alert</b>\n\n"
                . "👤 <b>User:</b> {$name}\n"
                . "📧 <b>Email:</b> {$email}\n"
                . "🏷 <b>Role:</b> {$type}\n"
                . "🏫 <b>School:</b> {$school}\n"
                . "🌐 <b>IP:</b> {$ip}\n"
                . "🕐 <b>Time:</b> {$time}";

            // Hand the slow Telegram API calls to the queue. Both the Superadmin
            // alert and (for school users) the School-bot alert are sent by the job.
            SendTelegramLoginAlert::dispatch($message, $user->school_id ?: null);
        } catch (\Throwable $e) {
            // Never let alert preparation affect the login process
            Log::error('SendLoginTelegramAlert: ' . $e->getMessage(), [
                'user_id' => $event->user->id ?? 'unknown',
            ]);
        }
    }
}

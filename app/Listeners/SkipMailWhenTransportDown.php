<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Models\School;
use App\Support\MailHealth;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Notifications\Events\NotificationSending;

/**
 * Cancels outbound email while the SMTP circuit breaker is open.
 *
 * Returning false from either of these events aborts the send before a socket is
 * opened, so a dead mail host costs one failed connection every COOLDOWN_MINUTES
 * instead of one per recipient.
 *
 * Auth-critical mail is deliberately NOT exempted here: if the host is refusing
 * connections, a password-reset send would fail anyway — it would just fail
 * slowly and noisily. {@see MailHealth::markUp()} reopens the breaker as soon as
 * an admin proves the settings work via "send test email".
 */
class SkipMailWhenTransportDown
{
    /**
     * Notification path — covers everything sent via $user->notify(...).
     */
    public function handleNotificationSending(NotificationSending $event): bool
    {
        if ($event->channel !== 'mail') {
            return true;
        }

        return !MailHealth::isDown($this->schoolFor($event->notification));
    }

    /**
     * Raw Mail::to(...)->send(...) path.
     */
    public function handleMessageSending(MessageSending $event): bool
    {
        return !MailHealth::isDown();
    }

    /**
     * Notifications in this codebase consistently expose the owning school as a
     * public $school property so queued sends can re-apply per-school SMTP.
     * Reuse it to key the breaker on the host the send would actually dial.
     */
    private function schoolFor(mixed $notification): ?School
    {
        $school = $notification->school ?? null;

        return $school instanceof School ? $school : null;
    }

    /**
     * @return array<class-string, string>
     */
    public function subscribe(): array
    {
        return [
            NotificationSending::class => 'handleNotificationSending',
            MessageSending::class      => 'handleMessageSending',
        ];
    }
}

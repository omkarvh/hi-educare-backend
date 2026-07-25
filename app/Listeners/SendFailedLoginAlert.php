<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Services\Alerts\AlertService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Brute-force tripwire: counts failed logins per account and per IP in a
 * rolling ~10-minute window and alerts the superadmin Telegram once the
 * threshold is crossed. Individual wrong-password attempts stay silent.
 *
 * Fast path: only cache increments run in-request; the Telegram HTTP call is
 * queued by AlertService::sendQueued(). Dedup keeps one alert per
 * account+IP pair per 30 minutes even under a sustained attack.
 */
class SendFailedLoginAlert
{
    private const THRESHOLD      = 5;
    private const WINDOW_MINUTES = 10;

    public function handle(Failed $event): void
    {
        try {
            $email = strtolower((string) ($event->credentials['email'] ?? 'unknown'));
            $ip    = request()->ip() ?? 'unknown';

            $emailCount = $this->bump('email:' . $email);
            $ipCount    = $this->bump('ip:' . $ip);

            if (max($emailCount, $ipCount) < self::THRESHOLD) {
                return;
            }

            $exists = $event->user !== null ? 'yes' : 'no such account';

            app(AlertService::class)->sendQueued(
                AlertService::CATEGORY_SECURITY,
                "🕵️ <b>Multiple failed logins</b>\n\n"
                    . '📧 <b>Account:</b> ' . e($email) . " (exists: {$exists})\n"
                    . '🌐 <b>IP:</b> ' . e($ip) . "\n"
                    . "🔢 <b>Failures (10 min):</b> account {$emailCount} / IP {$ipCount}\n"
                    . '🕐 ' . now()->format('d M Y, h:i A'),
                dedupKey: "failed-login:{$email}:{$ip}",
                dedupMinutes: 30
            );
        } catch (\Throwable $e) {
            Log::error('SendFailedLoginAlert: ' . $e->getMessage());
        }
    }

    private function bump(string $key): int
    {
        $cacheKey = 'alerts:failed-login:' . md5($key);

        // add() only sets the TTL on the first failure; increment() preserves
        // it, giving a rolling window without a scheduled reset.
        Cache::add($cacheKey, 0, now()->addMinutes(self::WINDOW_MINUTES));

        return (int) Cache::increment($cacheKey);
    }
}

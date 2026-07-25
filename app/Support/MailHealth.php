<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\School;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Circuit breaker for outbound SMTP.
 *
 * The problem this solves: with QUEUE_CONNECTION=sync every ShouldQueue
 * notification is delivered INLINE, inside the web request. Marking attendance
 * for a class of 40 fires 40 sequential SMTP connections. When the SMTP host is
 * unreachable — port blocked, DNS gone, credentials revoked — every one of those
 * 40 sends dials a dead socket, throws, and writes a full stack trace to the log.
 * One click produces 40 identical ERROR entries and a request that hangs for as
 * long as 40 TCP timeouts take. That is the log flood.
 *
 * A dead mail host does not recover between two sends 50ms apart. So the first
 * transport failure opens a breaker for that host:port, and every send during the
 * cooldown is skipped without dialling. One warning is logged when the breaker
 * opens; the rest are silent.
 *
 * Keyed by host:port, never globally — a school running its own working SMTP must
 * not be silenced because the platform relay is down, and vice versa.
 */
final class MailHealth
{
    /** How long a host stays "known down" before we retry it. */
    private const COOLDOWN_MINUTES = 15;

    private const KEY_PREFIX = 'mail_health:down:';

    /**
     * The host:port a send for this school will actually use.
     *
     * Mirrors the decision in {@see \App\Traits\AppliesSchoolSmtp}: a school with
     * its own complete SMTP config uses it, everyone else falls through to the
     * platform mailer.
     */
    public static function hostKey(?School $school = null): string
    {
        if ($school && $school->hasOwnMailer()) {
            $config = $school->mail_config;

            return strtolower((string) $config['host']) . ':' . (int) ($config['port'] ?? 587);
        }

        return strtolower((string) config('mail.mailers.smtp.host'))
            . ':' . (int) config('mail.mailers.smtp.port');
    }

    /**
     * Is this host currently in its post-failure cooldown?
     */
    public static function isDown(?School $school = null): bool
    {
        if (!config('mail.circuit_breaker', true)) {
            return false;
        }

        try {
            return Cache::has(self::cacheKey(self::hostKey($school)));
        } catch (\Throwable) {
            // A broken cache must never stop mail from being attempted.
            return false;
        }
    }

    /**
     * Open the breaker for a host. Logs once per cooldown window, not once per
     * recipient — the whole point of this class.
     */
    public static function markDown(string $reason, ?School $school = null): void
    {
        $host = self::hostKey($school);
        $key  = self::cacheKey($host);

        try {
            if (Cache::has($key)) {
                return; // already open — stay silent
            }

            Cache::put($key, [
                'host'   => $host,
                'reason' => \Illuminate\Support\Str::limit($reason, 300),
                'since'  => now()->toIso8601String(),
            ], now()->addMinutes(self::COOLDOWN_MINUTES));

            Log::warning('Mail transport unreachable — outbound email paused', [
                'host'            => $host,
                'reason'          => \Illuminate\Support\Str::limit($reason, 300),
                'paused_minutes'  => self::COOLDOWN_MINUTES,
                'school_id'       => $school?->id,
            ]);
        } catch (\Throwable $bookkeeping) {
            // Never let breaker bookkeeping become its own error source — but the
            // caller suppresses the default report on our behalf, so a broken
            // cache must not turn into total silence.
            Log::warning('Mail transport unreachable (breaker unavailable)', [
                'host'   => $host,
                'reason' => \Illuminate\Support\Str::limit($reason, 300),
                'cache'  => $bookkeeping->getMessage(),
            ]);
        }
    }

    /**
     * Trip the breaker if (and only if) this throwable is an SMTP transport
     * failure. Safe to call from any catch block; anything else is ignored.
     *
     * @return bool true when the throwable was a transport failure
     */
    public static function recordThrowable(\Throwable $e, ?School $school = null): bool
    {
        if (!self::isTransportFailure($e)) {
            return false;
        }

        self::markDown($e->getMessage(), $school);

        return true;
    }

    /**
     * Close the breaker — used by "send test email" so an admin who has just
     * fixed the SMTP settings does not have to wait out the cooldown.
     */
    public static function markUp(?School $school = null): void
    {
        try {
            Cache::forget(self::cacheKey(self::hostKey($school)));
        } catch (\Throwable) {
            // no-op
        }
    }

    /**
     * Current breaker state, for the System Health page.
     *
     * @return array{down: bool, host: string, reason: ?string, since: ?string}
     */
    public static function status(?School $school = null): array
    {
        $host = self::hostKey($school);

        try {
            $record = Cache::get(self::cacheKey($host));
        } catch (\Throwable) {
            $record = null;
        }

        return [
            'down'   => (bool) $record,
            'host'   => $host,
            'reason' => $record['reason'] ?? null,
            'since'  => $record['since'] ?? null,
        ];
    }

    /**
     * Does this throwable mean "the mail server could not be reached / refused
     * us", as opposed to a bad recipient address or a rendering bug?
     */
    public static function isTransportFailure(\Throwable $e): bool
    {
        for ($current = $e; $current !== null; $current = $current->getPrevious()) {
            if ($current instanceof TransportExceptionInterface) {
                return true;
            }
        }

        return false;
    }

    private static function cacheKey(string $host): string
    {
        return self::KEY_PREFIX . md5($host);
    }
}

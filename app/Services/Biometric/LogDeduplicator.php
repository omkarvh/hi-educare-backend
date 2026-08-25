<?php

namespace App\Services\Biometric;

use App\Models\School\BiometricLog;
use Carbon\Carbon;

/**
 * Single source of truth for punch deduplication, shared by every ingest path
 * (JSON webhook, iclock/ADMS, and the agent sync).
 *
 * The old webhook used a blanket 5-minute cache lock per (school, device, user),
 * which silently DROPPED a legitimate check-out that happened within 5 minutes of
 * a check-in — a real correctness bug and a source of "attendance is wrong"
 * complaints. This replaces it with two PUNCH-TIMESTAMP-based rules (not
 * wall-clock, so re-delivered batches behave the same as live ones):
 *
 *   1. Idempotency on the natural key (school, device, user, timestamp) — the
 *      same physical punch, re-delivered, is skipped. This is exactly how the
 *      agent path already dedups, so all three paths now behave identically.
 *   2. A short burst guard: if the nearest stored punch for the same
 *      (school, device, user) is within BURST_WINDOW_SECONDS of THIS punch's
 *      timestamp, treat it as a double-tap. A genuine check-out minutes after a
 *      check-in is far outside the window, so it is always kept.
 */
class LogDeduplicator
{
    /** Punch-time gap under which a second read is treated as a double-tap. */
    public const BURST_WINDOW_SECONDS = 10;

    /**
     * Decide whether a punch is a duplicate that should be skipped.
     *
     * @param  string  $timestamp  Normalized 'Y-m-d H:i:s'
     * @return bool  true = duplicate (skip it), false = new (insert it)
     */
    public function isDuplicate(int $schoolId, ?int $deviceId, string $userId, string $timestamp): bool
    {
        $userId = trim($userId);
        $punchAt = Carbon::parse($timestamp);

        $recent = BiometricLog::where('school_id', $schoolId)
            ->where('biometric_device_id', $deviceId)
            ->where('user_id', $userId)
            ->whereBetween('timestamp', [
                $punchAt->copy()->subSeconds(self::BURST_WINDOW_SECONDS)->toDateTimeString(),
                $punchAt->copy()->addSeconds(self::BURST_WINDOW_SECONDS)->toDateTimeString(),
            ])
            ->orderBy('timestamp')
            ->pluck('timestamp');

        foreach ($recent as $existing) {
            $existingAt = $existing instanceof Carbon ? $existing : Carbon::parse($existing);

            // Exact same punch already stored (idempotent re-delivery)…
            if ($existingAt->equalTo($punchAt)) {
                return true;
            }

            // …or a near-simultaneous read = double-tap.
            if (abs($existingAt->diffInSeconds($punchAt)) < self::BURST_WINDOW_SECONDS) {
                return true;
            }
        }

        return false;
    }
}

<?php

namespace App\Services\Biometric;

use App\Models\School\BiometricDevice;
use Illuminate\Support\Facades\Cache;

/**
 * Health + live-diagnostics for biometric devices.
 *
 * Two jobs:
 *  1. status()   — one consistent online/degraded/offline verdict per device,
 *                  reconciling each transport's real reporting cadence (the model
 *                  accessor `is_online` already fixed the old 5-vs-15 min bug;
 *                  this adds a human label + reason for the UI).
 *  2. inbound()  — a small per-device ring buffer of the most recent raw inbound
 *                  hits. This is the single biggest support-ticket killer: the
 *                  admin can SEE "the device is reaching us, here is the format /
 *                  here is the auth failure", instead of guessing.
 */
class DeviceHealthService
{
    private const RING_SIZE = 15;
    private const RING_TTL_HOURS = 24;

    private static function ringKey(int $deviceId): string
    {
        return "bio_inbound_{$deviceId}";
    }

    /**
     * Record one inbound hit for a device (called from the ingest controllers).
     *
     * @param  array{ok:bool, transport:string, format?:string, detail?:string}  $entry
     */
    public static function recordInbound(int $deviceId, array $entry): void
    {
        try {
            $buffer = Cache::get(self::ringKey($deviceId), []);

            array_unshift($buffer, [
                'at' => now()->toDateTimeString(),
                'ip' => request()->ip(),
                'ok' => (bool) ($entry['ok'] ?? true),
                'transport' => $entry['transport'] ?? 'unknown',
                'format' => $entry['format'] ?? null,
                'detail' => $entry['detail'] ?? null,
            ]);

            $buffer = array_slice($buffer, 0, self::RING_SIZE);
            Cache::put(self::ringKey($deviceId), $buffer, now()->addHours(self::RING_TTL_HOURS));
        } catch (\Throwable $e) {
            // Diagnostics must never break ingest.
        }
    }

    /** @return array<int, array> most-recent-first */
    public function inbound(int $deviceId): array
    {
        return Cache::get(self::ringKey($deviceId), []);
    }

    /**
     * @return array{state:string, label:string, reason:string}
     */
    public function status(BiometricDevice $device): array
    {
        if ($device->status !== 'active') {
            return ['state' => 'offline', 'label' => 'Disabled', 'reason' => 'Device is marked inactive.'];
        }

        if ($device->is_online) {
            return ['state' => 'online', 'label' => 'Online', 'reason' => 'Reporting normally.'];
        }

        $last = $device->push_mode === 'camera' ? $device->last_heartbeat_at : $device->last_synced_at;

        if (!$last) {
            return ['state' => 'offline', 'label' => 'Never connected', 'reason' => 'No data received from this device yet.'];
        }

        return [
            'state' => 'offline',
            'label' => 'Offline',
            'reason' => 'Last seen ' . $last->diffForHumans() . ($device->last_error ? ' · ' . $device->last_error : ''),
        ];
    }
}

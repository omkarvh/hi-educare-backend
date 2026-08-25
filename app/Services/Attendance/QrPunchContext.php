<?php

declare(strict_types=1);

namespace App\Services\Attendance;

use App\Models\User;
use Carbon\Carbon;

/**
 * The per-scan envelope the mobile scanner sends with a punch: who is operating,
 * where their device is, and (for an offline-queue flush) when the scan really
 * happened. The web kiosk does not use this — it is an on-campus trusted station
 * and punches "now" with no device/location attestation.
 *
 * Consumed by QrPunchCoordinator::authorizeAndPunch(); every field here exists so a
 * QR attendance record can stand as evidence (§4A of the scanner plan).
 */
final class QrPunchContext
{
    public function __construct(
        public readonly User $operator,
        public readonly ?float $latitude = null,
        public readonly ?float $longitude = null,
        public readonly ?float $accuracy = null,
        public readonly bool $isMocked = false,
        public readonly ?string $deviceUuid = null,
        public readonly ?Carbon $scannedAt = null,
        public readonly ?string $statusOverride = null,
        public readonly ?string $ip = null,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * One immutable row per QR scan decision (accepted or denied) made through the
 * staff-app scanner. Evidence trail — see the create_qr_scan_audits migration and
 * §4A.5 of docs/qr-attendance-staff-app-scanner-plan.md.
 *
 * Append-only: there is no updated_at and nothing in the app edits a row.
 */
class QrScanAudit extends Model
{
    use BelongsToSchool;

    /** Append-only — track creation time only, never an update. */
    const UPDATED_AT = null;

    protected $fillable = [
        'school_id',
        'operator_id',
        'target_type',
        'target_id',
        'outcome',
        'reason',
        'result',
        'scan_mode',
        'device_uuid',
        'ip',
        'latitude',
        'longitude',
        'accuracy',
        'is_mocked',
        'scanned_at',
    ];

    protected $casts = [
        'is_mocked'  => 'boolean',
        'latitude'   => 'float',
        'longitude'  => 'float',
        'accuracy'   => 'float',
        'scanned_at' => 'datetime',
    ];

    public const OUTCOME_ACCEPTED = 'accepted';
    public const OUTCOME_DENIED   = 'denied';
}

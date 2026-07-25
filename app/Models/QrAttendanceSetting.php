<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Per-school configuration for the QR Code / Barcode Attendance module.
 *
 * Scoped automatically to the authenticated user's school via BelongsToSchool.
 */
class QrAttendanceSetting extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'auto_attendance',
        'machine_types',
        'camera_facing',
        'require_signed_token',
        'allowed_formats',
        'scan_cooldown_seconds',
        'enabled',
    ];

    protected $casts = [
        'auto_attendance'      => 'boolean',
        'machine_types'        => 'array',
        'require_signed_token' => 'boolean',
        'allowed_formats'      => 'array',
        'scan_cooldown_seconds' => 'integer',
        'enabled'              => 'boolean',
    ];

    /** Sensible defaults used by the controllers when no row exists yet. */
    public const DEFAULT_FORMATS = ['QR_CODE', 'CODE_128'];

    public function hasMachineType(string $type): bool
    {
        return in_array($type, $this->machine_types ?? [], true);
    }

    public function formats(): array
    {
        $formats = $this->allowed_formats ?? [];
        return !empty($formats) ? $formats : self::DEFAULT_FORMATS;
    }
}

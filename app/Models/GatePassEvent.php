<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Append-only forensic trail for a gate pass — this is the table an inquiry actually reads.
 *
 * Deliberately NOT Auditable: the rows are themselves the audit record and are never
 * updated or deleted, so auditing them would only duplicate the data.
 *
 * Must not declare booted() — BelongsToSchool owns it.
 */
class GatePassEvent extends Model
{
    use HasFactory;
    use BelongsToSchool;

    public const CREATED = 'created';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const CONSENT_REQUESTED = 'consent_requested';
    public const CONSENT_GRANTED = 'consent_granted';
    public const SCANNED_OUT = 'scanned_out';
    public const SCANNED_IN = 'scanned_in';
    /** A code the gate refused. Kept because a refusal is itself evidence. */
    public const SCAN_DENIED = 'scan_denied';
    public const MANUAL_OUT = 'manual_out';
    public const MANUAL_IN = 'manual_in';
    public const CANCELLED = 'cancelled';
    public const EXPIRED = 'expired';
    public const ATTENDANCE_APPLIED = 'attendance_applied';

    public const LABELS = [
        self::CREATED => 'Pass created',
        self::APPROVED => 'Approved',
        self::REJECTED => 'Rejected',
        self::CONSENT_REQUESTED => 'Parent consent requested',
        self::CONSENT_GRANTED => 'Parent consent granted',
        self::SCANNED_OUT => 'Scanned out at gate',
        self::SCANNED_IN => 'Scanned back in',
        self::SCAN_DENIED => 'Scan denied at gate',
        self::MANUAL_OUT => 'Marked out (manual)',
        self::MANUAL_IN => 'Marked back in (manual)',
        self::CANCELLED => 'Cancelled',
        self::EXPIRED => 'Expired',
        self::ATTENDANCE_APPLIED => 'Attendance updated',
    ];

    protected $fillable = [
        'school_id',
        'gate_pass_id',
        'event',
        'actor_user_id',
        'occurred_at',
        'meta',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'meta' => 'array',
    ];

    public function gatePass()
    {
        return $this->belongsTo(GatePass::class);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function label(): string
    {
        return self::LABELS[$this->event] ?? ucfirst(str_replace('_', ' ', (string) $this->event));
    }
}

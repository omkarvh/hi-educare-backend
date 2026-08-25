<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * A gate pass — authorisation for a student or staff member to cross the gate at a time
 * when crossing it is not routine. See docs/gate-pass-module-plan.md.
 *
 * NOTE: this model must never declare booted(). BelongsToSchool defines it, and an
 * override silently kills SchoolScope + the automatic school_id (cross-tenant leak).
 * Token generation and numbering therefore live in GatePassService, not in a model hook.
 */
class GatePass extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;
    use BelongsToSchool;
    use SoftDeletes;

    /** Pass types. */
    public const TYPE_STUDENT_EXIT = 'student_exit';
    public const TYPE_STAFF_SHORT_LEAVE = 'staff_short_leave';
    public const TYPE_STAFF_OUT_DUTY = 'staff_out_duty';

    /** Lifecycle states. */
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_OUT = 'out';
    public const STATUS_RETURNED = 'returned';
    public const STATUS_EXPIRED = 'expired';

    /** What crossing the gate does to the day's attendance. */
    public const EFFECT_NONE = 'none';
    public const EFFECT_HALF_DAY = 'half_day';
    public const EFFECT_ABSENT = 'absent';
    public const EFFECT_KEEP_PRESENT = 'keep_present';

    public const TYPES = [
        self::TYPE_STUDENT_EXIT => 'Student Exit',
        self::TYPE_STAFF_SHORT_LEAVE => 'Staff Short Leave',
        self::TYPE_STAFF_OUT_DUTY => 'Staff Out Duty',
    ];

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_REJECTED => 'Rejected',
        self::STATUS_CANCELLED => 'Cancelled',
        self::STATUS_OUT => 'Out',
        self::STATUS_RETURNED => 'Returned',
        self::STATUS_EXPIRED => 'Expired',
    ];

    public const EFFECTS = [
        self::EFFECT_NONE => 'No change',
        self::EFFECT_HALF_DAY => 'Mark Half Day',
        self::EFFECT_ABSENT => 'Mark Absent',
        self::EFFECT_KEEP_PRESENT => 'Keep Present',
    ];

    protected $fillable = [
        'school_id',
        'pass_no',
        'pass_type',
        'student_id',
        'staff_id',
        'school_class_id',
        'section_id',
        'reason_id',
        'reason_text',
        'source',
        'requested_by_user_id',
        'requested_at',
        'exit_expected_at',
        'is_return_expected',
        'return_expected_at',
        'status',
        'approved_by_user_id',
        'approved_at',
        'rejection_reason',
        'escort_name',
        'escort_relation',
        'escort_phone',
        'escort_id_proof',
        'escort_photo',
        'escort_verified_by_user_id',
        'consent_mode',
        'consent_at',
        'consent_by_user_id',
        'consent_phone',
        'gate_out_at',
        'gate_out_by_user_id',
        'gate_in_at',
        'gate_in_by_user_id',
        'gate_name',
        'attendance_effect',
        'attendance_applied',
        'verify_token',
        'notes',
    ];

    protected $casts = [
        'requested_at' => 'datetime',
        'exit_expected_at' => 'datetime',
        'return_expected_at' => 'datetime',
        'approved_at' => 'datetime',
        'consent_at' => 'datetime',
        'gate_out_at' => 'datetime',
        'gate_in_at' => 'datetime',
        'is_return_expected' => 'boolean',
        'attendance_applied' => 'boolean',
    ];

    /**
     * The verify token is the pass's secret — a leaked audit row would let anyone forge a
     * gate scan, so it never enters the audit trail.
     */
    protected array $auditExclude = ['verify_token'];

    // ---------------------------------------------------------------- relationships

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function reason()
    {
        return $this->belongsTo(GatePassReason::class, 'reason_id');
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function gateOutBy()
    {
        return $this->belongsTo(User::class, 'gate_out_by_user_id');
    }

    public function gateInBy()
    {
        return $this->belongsTo(User::class, 'gate_in_by_user_id');
    }

    public function events()
    {
        return $this->hasMany(GatePassEvent::class)->orderBy('occurred_at');
    }

    // ---------------------------------------------------------------------- scopes

    public function scopeStudentPasses(Builder $query): Builder
    {
        return $query->where('pass_type', self::TYPE_STUDENT_EXIT);
    }

    public function scopeStaffPasses(Builder $query): Builder
    {
        return $query->whereIn('pass_type', [self::TYPE_STAFF_SHORT_LEAVE, self::TYPE_STAFF_OUT_DUTY]);
    }

    /** Passes issued for a given day, keyed on the expected exit. */
    public function scopeForDate(Builder $query, $date): Builder
    {
        return $query->whereDate('exit_expected_at', $date);
    }

    /** Still in play today: awaiting approval, approved but not yet out, or out. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_APPROVED, self::STATUS_OUT]);
    }

    public function scopeCurrentlyOut(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_OUT);
    }

    // --------------------------------------------------------------------- helpers

    public function isStudentPass(): bool
    {
        return $this->pass_type === self::TYPE_STUDENT_EXIT;
    }

    /** The person the pass is for, whichever kind it is. */
    public function subject(): Student|Staff|null
    {
        return $this->isStudentPass() ? $this->student : $this->staff;
    }

    /**
     * Students carry a full_name accessor; staff names live on the linked User.
     */
    public function subjectName(): string
    {
        if ($this->isStudentPass()) {
            return $this->student?->full_name ?: '—';
        }

        return $this->staff?->user?->name ?: '—';
    }

    public function reasonLabel(): string
    {
        return $this->reason?->name ?? ($this->reason_text ?: '—');
    }

    public function canBeApproved(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function canGoOut(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function canComeBack(): bool
    {
        return $this->status === self::STATUS_OUT;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    /** Bootstrap colour suffix used by the list chips and the show page. */
    public function statusColor(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'warning',
            self::STATUS_APPROVED => 'info',
            self::STATUS_OUT => 'primary',
            self::STATUS_RETURNED => 'success',
            self::STATUS_REJECTED, self::STATUS_CANCELLED => 'danger',
            self::STATUS_EXPIRED => 'secondary',
            default => 'secondary',
        };
    }
}

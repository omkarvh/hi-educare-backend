<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A statutory compliance document with renewal tracking. Do NOT define booted()
 * — it would shadow BelongsToSchool's booted() and kill SchoolScope (leak).
 *
 * Status values (computed by DocumentExpiryService):
 *   no_expiry | valid | expiring | expired
 */
class ComplianceDocument extends Model
{
    use BelongsToSchool;

    public const OWNER_SCHOOL  = 'school';
    public const OWNER_STUDENT = 'student';
    public const OWNER_STAFF   = 'staff';

    public const STATUS_NO_EXPIRY = 'no_expiry';
    public const STATUS_VALID     = 'valid';
    public const STATUS_EXPIRING  = 'expiring';
    public const STATUS_EXPIRED   = 'expired';

    protected $fillable = [
        'school_id', 'owner_type', 'owner_id', 'category', 'title', 'doc_number',
        'issuing_authority', 'issue_date', 'expiry_date', 'status', 'reminder_days',
        'file_path', 'verified_by', 'verified_at', 'notes',
    ];

    protected $casts = [
        'issue_date'    => 'date',
        'expiry_date'   => 'date',
        'verified_at'   => 'datetime',
        'reminder_days' => 'array',
    ];

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /** Resolve the owning student/staff model (null for school-level docs). */
    public function owner()
    {
        return match ($this->owner_type) {
            self::OWNER_STUDENT => Student::find($this->owner_id),
            self::OWNER_STAFF   => Staff::find($this->owner_id),
            default             => null,
        };
    }

    public function scopeOwnerType(Builder $q, string $type): Builder
    {
        return $q->where('owner_type', $type);
    }

    public function scopeExpiring(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_EXPIRING);
    }

    public function scopeExpired(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_EXPIRED);
    }

    /** Docs with an expiry date (candidates for the expiry scan/reminders). */
    public function scopeWithExpiry(Builder $q): Builder
    {
        return $q->whereNotNull('expiry_date');
    }

    public function isVerified(): bool
    {
        return $this->verified_at !== null;
    }
}

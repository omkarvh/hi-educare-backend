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
 * A contract / third-party worker: housekeeping, canteen, security, gardener, a driver on
 * a transport contract, an electrician here for one afternoon.
 *
 * One-day and long-term are the same record — only `valid_to` differs.
 *
 * Must never declare booted() — BelongsToSchool owns it, and an override silently kills
 * SchoolScope and the automatic school_id.
 */
class CampusWorker extends Model implements Auditable
{
    use HasFactory;
    use \OwenIt\Auditing\Auditable;
    use BelongsToSchool;
    use SoftDeletes;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_BLOCKED = 'blocked';

    /**
     * Suggestions for the category datalist. Free text is still accepted — this is a
     * convenience, not a constraint, which is exactly why it is not a table.
     */
    public const CATEGORIES = [
        'housekeeping' => 'Housekeeping',
        'canteen' => 'Canteen',
        'security' => 'Security',
        'transport' => 'Transport',
        'maintenance' => 'Maintenance',
        'construction' => 'Construction',
        'coach' => 'Coach / Instructor',
        'vendor' => 'Vendor',
        'other' => 'Other',
    ];

    protected $fillable = [
        'school_id',
        'worker_code',
        'name',
        'phone',
        'photo',
        'category',
        'agency_name',
        'agency_contact',
        'id_proof',
        'valid_from',
        'valid_to',
        'police_verified',
        'police_verified_on',
        'police_document',
        'status',
        'notes',
        'verify_token',
    ];

    protected $casts = [
        'valid_from' => 'date',
        'valid_to' => 'date',
        'police_verified_on' => 'date',
        'police_verified' => 'boolean',
    ];

    /** The badge's secret — a leaked audit row would let anyone forge a gate scan. */
    protected array $auditExclude = ['verify_token'];

    public function logs()
    {
        return $this->hasMany(CampusWorkerLog::class);
    }

    /** Today's log row, if they have been scanned in today. */
    public function todayLog()
    {
        return $this->hasOne(CampusWorkerLog::class)->whereDate('log_date', now()->toDateString());
    }

    // ---------------------------------------------------------------------- scopes

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeBlocked(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_BLOCKED);
    }

    /** Valid on a given date — derived, never a stored flag. */
    public function scopeValidOn(Builder $query, $date = null): Builder
    {
        $date = $date ?: now()->toDateString();

        return $query->whereDate('valid_from', '<=', $date)
            ->whereDate('valid_to', '>=', $date);
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereDate('valid_to', '<', now()->toDateString());
    }

    /** Cleared to walk in today: active, in date. */
    public function scopeAdmissibleToday(Builder $query): Builder
    {
        return $query->active()->validOn();
    }

    // --------------------------------------------------------------------- helpers

    public function isBlocked(): bool
    {
        return $this->status === self::STATUS_BLOCKED;
    }

    public function isExpired(): bool
    {
        return $this->valid_to !== null && $this->valid_to->isBefore(now()->startOfDay());
    }

    public function notYetValid(): bool
    {
        return $this->valid_from !== null && $this->valid_from->isAfter(now()->endOfDay());
    }

    public function isAdmissibleToday(): bool
    {
        return ! $this->isBlocked() && ! $this->isExpired() && ! $this->notYetValid();
    }

    /** True for a worker registered for a single day — the one-off case. */
    public function isSingleDay(): bool
    {
        return $this->valid_from && $this->valid_to
            && $this->valid_from->isSameDay($this->valid_to);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst(str_replace('_', ' ', (string) $this->category));
    }

    /** Derived state for the list chip — never stored. */
    public function stateLabel(): string
    {
        return match (true) {
            $this->isBlocked() => 'Blocked',
            $this->isExpired() => 'Expired',
            $this->notYetValid() => 'Not started',
            default => 'Active',
        };
    }

    public function stateColor(): string
    {
        return match (true) {
            $this->isBlocked(), $this->isExpired() => 'danger',
            $this->notYetValid() => 'secondary',
            default => 'success',
        };
    }

    /** Days remaining, negative once expired. Null when there is no end date. */
    public function daysRemaining(): ?int
    {
        return $this->valid_to
            ? (int) now()->startOfDay()->diffInDays($this->valid_to->startOfDay(), false)
            : null;
    }
}

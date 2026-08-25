<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One piece of a bus's paperwork (plan §4.7).
 *
 * NOTE: do not add a booted() method. BelongsToSchool defines booted() to
 * install SchoolScope; overriding it silently disables tenant scoping.
 */
class VehicleDocument extends Model
{
    use HasFactory, BelongsToSchool, SoftDeletes;

    public const TYPE_RC = 'rc';
    public const TYPE_INSURANCE = 'insurance';
    public const TYPE_FITNESS = 'fitness';
    public const TYPE_PERMIT = 'permit';
    public const TYPE_PUC = 'puc';
    public const TYPE_TAX = 'tax';
    public const TYPE_OTHER = 'other';

    public const TYPES = [
        self::TYPE_RC => 'Registration Certificate (RC)',
        self::TYPE_INSURANCE => 'Insurance',
        self::TYPE_FITNESS => 'Fitness Certificate',
        self::TYPE_PERMIT => 'Permit',
        self::TYPE_PUC => 'Pollution (PUC)',
        self::TYPE_TAX => 'Road Tax',
        self::TYPE_OTHER => 'Other',
    ];

    protected $fillable = [
        'school_id',
        'vehicle_id',
        'type',
        'number',
        'issued_on',
        'expires_on',
        'file_path',
        'reminder_days',
        'notes',
        'last_reminded_on',
    ];

    protected $casts = [
        'issued_on' => 'date',
        'expires_on' => 'date',
        'last_reminded_on' => 'date',
        'reminder_days' => 'integer',
    ];

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst((string) $this->type);
    }

    /**
     * Days until expiry — negative once lapsed, null when the document has no
     * expiry at all (an RC book).
     */
    public function daysToExpiry(?\Carbon\CarbonInterface $now = null): ?int
    {
        if (! $this->expires_on) {
            return null;
        }

        return (int) ($now ?? now())->startOfDay()
            ->diffInDays($this->expires_on->startOfDay(), false);
    }

    public function isExpired(?\Carbon\CarbonInterface $now = null): bool
    {
        $days = $this->daysToExpiry($now);

        return $days !== null && $days < 0;
    }

    /** Inside its own warning window, but not yet lapsed. */
    public function isExpiringSoon(?\Carbon\CarbonInterface $now = null): bool
    {
        $days = $this->daysToExpiry($now);

        return $days !== null && $days >= 0 && $days <= $this->reminder_days;
    }

    /** `expired` | `expiring` | `valid` | `no_expiry` — drives every badge. */
    public function statusKey(?\Carbon\CarbonInterface $now = null): string
    {
        if (! $this->expires_on) {
            return 'no_expiry';
        }

        if ($this->isExpired($now)) {
            return 'expired';
        }

        return $this->isExpiringSoon($now) ? 'expiring' : 'valid';
    }

    /** Documents that need chasing, soonest first. */
    public function scopeNeedingAttention($query, ?\Carbon\CarbonInterface $now = null)
    {
        $now = $now ?? now();

        return $query->whereNotNull('expires_on')
            // `reminder_days` is per row, so the window cannot be a fixed date
            // range — compare against each document's own lead time.
            ->whereRaw('DATE_SUB(expires_on, INTERVAL reminder_days DAY) <= ?', [$now->toDateString()])
            ->orderBy('expires_on');
    }
}

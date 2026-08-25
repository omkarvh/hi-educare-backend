<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Something the driver reported from the road (plan §4.6).
 *
 * NOTE: do not add a booted() method. BelongsToSchool defines booted() to
 * install SchoolScope; overriding it silently disables tenant scoping.
 */
class TripIncident extends Model
{
    use HasFactory, BelongsToSchool;

    public const TYPE_SOS = 'sos';
    public const TYPE_BREAKDOWN = 'breakdown';
    public const TYPE_ACCIDENT = 'accident';
    public const TYPE_TRAFFIC = 'traffic_jam';
    public const TYPE_DETOUR = 'detour';
    public const TYPE_LATE_START = 'late_start';
    public const TYPE_OTHER = 'other';

    /** What the driver app may report. `late_start` is the server's to write. */
    public const DRIVER_REPORTABLE = [
        self::TYPE_SOS,
        self::TYPE_BREAKDOWN,
        self::TYPE_ACCIDENT,
        self::TYPE_TRAFFIC,
        self::TYPE_DETOUR,
        self::TYPE_OTHER,
    ];

    public const SEVERITY_LOW = 'low';
    public const SEVERITY_MEDIUM = 'medium';
    public const SEVERITY_HIGH = 'high';
    public const SEVERITY_CRITICAL = 'critical';

    public const SEVERITIES = [
        self::SEVERITY_LOW,
        self::SEVERITY_MEDIUM,
        self::SEVERITY_HIGH,
        self::SEVERITY_CRITICAL,
    ];

    /**
     * The severity a type carries when the app does not say.
     *
     * SOS is always critical and is deliberately not overridable from the
     * request: the one button whose whole purpose is "drop everything" must not
     * be downgradeable by a malformed payload.
     */
    public const DEFAULT_SEVERITY = [
        self::TYPE_SOS => self::SEVERITY_CRITICAL,
        self::TYPE_ACCIDENT => self::SEVERITY_HIGH,
        self::TYPE_BREAKDOWN => self::SEVERITY_HIGH,
        self::TYPE_TRAFFIC => self::SEVERITY_LOW,
        self::TYPE_DETOUR => self::SEVERITY_LOW,
        self::TYPE_LATE_START => self::SEVERITY_MEDIUM,
        self::TYPE_OTHER => self::SEVERITY_MEDIUM,
    ];

    protected $fillable = [
        'school_id',
        'vehicle_trip_id',
        'vehicle_id',
        'transport_driver_id',
        'type',
        'severity',
        'lat',
        'lng',
        'note',
        'photo_path',
        'reported_at',
        'acknowledged_at',
        'acknowledged_by',
        'resolved_at',
        'client_event_id',
    ];

    protected $casts = [
        'reported_at' => 'datetime',
        'acknowledged_at' => 'datetime',
        'resolved_at' => 'datetime',
        'lat' => 'decimal:7',
        'lng' => 'decimal:7',
    ];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(VehicleTrip::class, 'vehicle_trip_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(TransportDriver::class, 'transport_driver_id');
    }

    public function acknowledger(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    /** Still needs someone to deal with it. */
    public function scopeOpen($query)
    {
        return $query->whereNull('resolved_at');
    }

    public function isSos(): bool
    {
        return $this->type === self::TYPE_SOS;
    }

    /** Human label for the console and the app. */
    public function label(): string
    {
        return match ($this->type) {
            self::TYPE_SOS => 'SOS — emergency',
            self::TYPE_BREAKDOWN => 'Breakdown',
            self::TYPE_ACCIDENT => 'Accident',
            self::TYPE_TRAFFIC => 'Stuck in traffic',
            self::TYPE_DETOUR => 'Taking a detour',
            self::TYPE_LATE_START => 'Late start',
            default => 'Other',
        };
    }
}

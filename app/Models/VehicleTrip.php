<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One run of a bus — the unit of record for the transport module.
 *
 * NOTE: do not add a booted() method. BelongsToSchool defines booted() to
 * install SchoolScope; overriding it silently disables tenant scoping.
 */
class VehicleTrip extends Model
{
    use HasFactory, BelongsToSchool;

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_ABANDONED = 'abandoned';

    public const DIRECTION_PICKUP = 'pickup';
    public const DIRECTION_DROP = 'drop';

    public const DIRECTIONS = [
        self::DIRECTION_PICKUP => 'Pickup',
        self::DIRECTION_DROP => 'Drop',
    ];

    protected $fillable = [
        'school_id',
        'vehicle_id',
        'transport_route_id',
        'transport_route_schedule_id',
        'transport_driver_id',
        'trip_date',
        'direction',
        'status',
        'started_at',
        'ended_at',
        'start_odometer',
        'end_odometer',
        'distance_km',
        'start_lat',
        'start_lng',
        'end_lat',
        'end_lng',
        'max_speed',
        'avg_speed',
        'planned_start_time',
        'delay_minutes',
        'student_total',
        'student_picked',
        'student_absent',
        'started_by',
        'closed_by',
        'cancelled_reason',
        'note',
    ];

    protected $casts = [
        'trip_date' => 'date',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'distance_km' => 'decimal:2',
        'max_speed' => 'decimal:2',
        'avg_speed' => 'decimal:2',
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function route()
    {
        return $this->belongsTo(TransportRoute::class, 'transport_route_id');
    }

    public function schedule()
    {
        return $this->belongsTo(TransportRouteSchedule::class, 'transport_route_schedule_id');
    }

    public function driver()
    {
        return $this->belongsTo(TransportDriver::class, 'transport_driver_id');
    }

    /** Boarding records for this run — the inverse of TripStudentEvent::trip(). */
    public function studentEvents()
    {
        return $this->hasMany(TripStudentEvent::class, 'vehicle_trip_id');
    }

    public function trackings()
    {
        return $this->hasMany(VehicleTracking::class);
    }

    public function stopArrivals()
    {
        return $this->hasMany(StopArrival::class);
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_IN_PROGRESS;
    }

    public function scopeOpen($query)
    {
        return $query->where('status', self::STATUS_IN_PROGRESS);
    }

    public function scopeForDate($query, $date)
    {
        return $query->whereDate('trip_date', $date);
    }

    /**
     * Total distance from the breadcrumb trail (haversine between consecutive
     * pings), plus max/avg speed.
     *
     * Derived from pings rather than the odometer because the odometer is
     * optional and hand-typed; when both exist the odometer reading is the more
     * trustworthy of the two and end() prefers it.
     */
    public function summariseFromPings(): array
    {
        $points = $this->trackings()->orderBy('recorded_at')->get(['latitude', 'longitude', 'speed']);

        if ($points->count() < 2) {
            return ['distance_km' => 0.0, 'max_speed' => 0.0, 'avg_speed' => 0.0];
        }

        $distance = 0.0;
        for ($i = 1; $i < $points->count(); $i++) {
            $distance += self::haversine(
                (float) $points[$i - 1]->latitude,
                (float) $points[$i - 1]->longitude,
                (float) $points[$i]->latitude,
                (float) $points[$i]->longitude
            );
        }

        return [
            'distance_km' => round($distance, 2),
            'max_speed' => round((float) $points->max('speed'), 2),
            'avg_speed' => round((float) $points->avg('speed'), 2),
        ];
    }

    public static function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}

<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A student's boarding record for one trip.
 *
 * NOTE: do not add a booted() method. BelongsToSchool defines booted() to
 * install SchoolScope; overriding it silently disables tenant scoping.
 */
class TripStudentEvent extends Model
{
    use HasFactory, BelongsToSchool;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PICKED = 'picked';
    public const STATUS_ABSENT = 'absent';
    public const STATUS_DROPPED = 'dropped';
    public const STATUS_NO_SHOW = 'no_show';
    public const STATUS_DROPPED_ELSEWHERE = 'dropped_elsewhere';

    public const STATUSES = [
        self::STATUS_PENDING => 'Pending',
        self::STATUS_PICKED => 'Picked up',
        self::STATUS_ABSENT => 'Absent',
        self::STATUS_DROPPED => 'Dropped',
        self::STATUS_NO_SHOW => 'Did not board',
        self::STATUS_DROPPED_ELSEWHERE => 'Dropped elsewhere',
    ];

    /** Statuses a driver may set from the app. `pending` is the absence of an action. */
    public const DRIVER_SETTABLE = [
        self::STATUS_PICKED,
        self::STATUS_ABSENT,
        self::STATUS_DROPPED,
        self::STATUS_NO_SHOW,
        self::STATUS_DROPPED_ELSEWHERE,
    ];

    protected $fillable = [
        'school_id',
        'vehicle_trip_id',
        'student_id',
        'route_stop_id',
        'status',
        'event_at',
        'lat',
        'lng',
        'method',
        'recorded_by_driver_id',
        'client_event_id',
        'note',
        'photo_path',
        'guardian_notified_at',
    ];

    protected $casts = [
        'event_at' => 'datetime',
        'guardian_notified_at' => 'datetime',
    ];

    public function trip()
    {
        return $this->belongsTo(VehicleTrip::class, 'vehicle_trip_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function routeStop()
    {
        return $this->belongsTo(RouteStop::class);
    }

    public function driver()
    {
        return $this->belongsTo(TransportDriver::class, 'recorded_by_driver_id');
    }

    /** Statuses that mean the child is on the bus (or was). */
    public function isOnBoard(): bool
    {
        return in_array($this->status, [self::STATUS_PICKED, self::STATUS_DROPPED], true);
    }
}

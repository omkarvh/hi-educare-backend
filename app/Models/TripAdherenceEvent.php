<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One rung of the "did the bus actually leave?" ladder, or one app-reported
 * alarm outcome.
 *
 * NOTE: do not add a booted() method. BelongsToSchool defines booted() to
 * install SchoolScope; overriding it silently disables tenant scoping.
 */
class TripAdherenceEvent extends Model
{
    use HasFactory, BelongsToSchool;

    public const TYPE_REMINDER = 'reminder';
    public const TYPE_NOT_STARTED = 'not_started';
    public const TYPE_ESCALATED = 'escalated';
    public const TYPE_MISSED = 'missed';
    public const TYPE_DECLINED = 'declined';
    public const TYPE_LATE_START = 'late_start';
    public const TYPE_ALARM_FIRED = 'alarm_fired';
    public const TYPE_SNOOZED = 'snoozed';
    public const TYPE_AUTO_STARTED = 'auto_started';
    public const TYPE_SILENT_GAP = 'silent_gap';
    public const TYPE_PERMISSION_LOST = 'permission_lost';

    /** Types the driver app may report about itself. */
    public const APP_REPORTABLE = [
        self::TYPE_ALARM_FIRED,
        self::TYPE_SNOOZED,
        self::TYPE_AUTO_STARTED,
        self::TYPE_PERMISSION_LOST,
    ];

    public const STAGE_T30 = 't-30';
    public const STAGE_T10 = 't-10';
    public const STAGE_OVERDUE = 'overdue';
    public const STAGE_MANAGER = 'manager';
    public const STAGE_ADMIN = 'admin';
    public const STAGE_MISSED = 'missed';
    public const STAGE_DECLINED = 'declined';

    protected $fillable = [
        'school_id',
        'transport_route_schedule_id',
        'vehicle_trip_id',
        'transport_driver_id',
        'trip_date',
        'type',
        'stage',
        'offset_minutes',
        'channel',
        'recipient_type',
        'recipient_id',
        'meta',
    ];

    protected $casts = [
        'trip_date' => 'date',
        'meta' => 'array',
    ];

    public function schedule()
    {
        return $this->belongsTo(TransportRouteSchedule::class, 'transport_route_schedule_id');
    }

    public function trip()
    {
        return $this->belongsTo(VehicleTrip::class, 'vehicle_trip_id');
    }

    public function driver()
    {
        return $this->belongsTo(TransportDriver::class, 'transport_driver_id');
    }
}

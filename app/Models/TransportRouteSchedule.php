<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * When a route runs — the timetable a driver's day is built from.
 *
 * NOTE: do not add a booted() method. BelongsToSchool defines booted() to
 * install SchoolScope; overriding it silently disables tenant scoping.
 */
class TransportRouteSchedule extends Model
{
    use HasFactory, BelongsToSchool;

    public const DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

    protected $fillable = [
        'school_id',
        'transport_route_id',
        'direction',
        'label',
        'start_time',
        'end_time',
        'days_of_week',
        'vehicle_id',
        'transport_driver_id',
        'grace_minutes',
        'alerts_enabled',
        'is_active',
    ];

    protected $casts = [
        'days_of_week' => 'array',
        'alerts_enabled' => 'boolean',
        'is_active' => 'boolean',
        'grace_minutes' => 'integer',
    ];

    public function route()
    {
        return $this->belongsTo(TransportRoute::class, 'transport_route_id');
    }

    /** The schedule's own bus if overridden, otherwise the route's. */
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver()
    {
        return $this->belongsTo(TransportDriver::class, 'transport_driver_id');
    }

    public function trips()
    {
        return $this->hasMany(VehicleTrip::class);
    }

    public function effectiveVehicleId(): ?int
    {
        return $this->vehicle_id ?? $this->route?->vehicle_id;
    }

    /**
     * Does this schedule run on the given date?
     *
     * An empty days_of_week means "every day the school runs" rather than
     * "never" — a school that never opens this editor should not silently lose
     * its schedules.
     */
    public function runsOn(Carbon $date): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $days = $this->days_of_week;

        if (blank($days)) {
            return true;
        }

        return in_array(strtolower($date->format('D')), array_map('strtolower', $days), true);
    }

    public function displayLabel(): string
    {
        if (filled($this->label)) {
            return $this->label;
        }

        return ($this->direction === VehicleTrip::DIRECTION_DROP ? 'Drop' : 'Pickup')
            . ' · ' . Carbon::parse($this->start_time)->format('h:i A');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}

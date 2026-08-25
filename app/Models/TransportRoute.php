<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TransportRoute extends Model
{
    use HasFactory, BelongsToSchool;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'school_id',
        'vehicle_id',
        'name',
        'fare',
        'start_time',
        'end_time',
    ];

    /**
     * Get the vehicle assigned to this route.
     */
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Get all of the stops for this route.
     */
    public function stops()
    {
        return $this->hasMany(RouteStop::class)->orderBy('stop_order');
    }

    /** When this route runs — the timetable behind the driver's "today" list. */
    public function schedules()
    {
        return $this->hasMany(TransportRouteSchedule::class)->orderBy('start_time');
    }

    public function trips()
    {
        return $this->hasMany(VehicleTrip::class);
    }

    /**
     * The students that belong to the route.
     */
    public function students()
    {
        // This defines the many-to-many relationship through our pivot table
        return $this->belongsToMany(Student::class, 'student_transports');
    }
    // =========================================================================
    // THE FIX: Add this missing relationship method
    // This defines the connection to the student_transports table.
    // =========================================================================
    /**
     * Get all of the student assignments for the route.
     */
    public function studentAssignments()
    {
        return $this->hasMany(StudentTransport::class);
    }
}
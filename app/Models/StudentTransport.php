<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentTransport extends Model
{
    use HasFactory, BelongsToSchool;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'school_id',
        'student_id',
        'transport_route_id',
        'route_stop_id',
        'status',
    ];

    /**
     * Get the student associated with this transport record.
     */
    public function student()
    {
        return $this->belongsTo(Student::class);
    }
    
    /**
     * Get the route associated with this transport record.
     */
    public function route()
    {
        return $this->belongsTo(TransportRoute::class, 'transport_route_id');
    }

    public function routeStop()
    {
        return $this->belongsTo(RouteStop::class, 'route_stop_id');
    }    

    /**
     * Get the specific stop for this student's assignment.
     */
    public function stop()
    {
        return $this->belongsTo(RouteStop::class, 'route_stop_id');
    }
}
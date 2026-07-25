<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProximityAlert extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'vehicle_id',
        'route_stop_id',
        'student_id',
        'trip_date',
        'distance_km',
        'notified_at',
    ];

    protected $casts = [
        'trip_date' => 'date',
        'notified_at' => 'datetime',
        'distance_km' => 'decimal:2',
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function routeStop()
    {
        return $this->belongsTo(RouteStop::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}

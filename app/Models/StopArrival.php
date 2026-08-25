<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StopArrival extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'vehicle_id',
        'vehicle_trip_id',
        'route_stop_id',
        'trip_date',
        'source',
        'arrival_lat',
        'arrival_lng',
        'arrived_at',
        'departed_at',
    ];

    protected $casts = [
        'trip_date' => 'date',
        'arrived_at' => 'datetime',
        'departed_at' => 'datetime',
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function routeStop()
    {
        return $this->belongsTo(RouteStop::class);
    }
}

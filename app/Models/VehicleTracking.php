<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VehicleTracking extends Model
{
    use HasFactory;

    /**
     * We don't need the default created_at and updated_at timestamps
     * because we have our own 'recorded_at' field.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'vehicle_id',
        'vehicle_trip_id',
        'latitude',
        'longitude',
        'speed',
        'recorded_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'recorded_at' => 'datetime',
    ];

    /**
     * Get the vehicle that this tracking record belongs to.
     */
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }
}
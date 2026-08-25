<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'vehicle_number',
        'model',
        'capacity',
        'driver_name',
        'driver_phone',
        'driver_password', // <--- Added
        'gps_device_imei',
        'api_token',
        'tracking_enabled',
        'is_trip_active', // <--- Added
        'note',
    ];

    protected $hidden = [
        'driver_password', // Hide password from API responses
        'api_token',
    ];

    protected $casts = [
        'tracking_enabled' => 'boolean',
        'is_trip_active' => 'boolean',
        'driver_password' => 'hashed', // Laravel automatically hashes this on save
    ];

    public function vehicleTrackings(): HasMany
    {
        return $this->hasMany(VehicleTracking::class);
    }
    
    // Ensure you have this relationship for later
    public function transportRoutes(): HasMany
    {
        return $this->hasMany(TransportRoute::class);
    }

    public function trips(): HasMany
    {
        return $this->hasMany(VehicleTrip::class);
    }

    public function drivers(): HasMany
    {
        return $this->hasMany(TransportDriver::class);
    }

    /** RC, insurance, fitness, permit, PUC — see VehicleDocument. */
    public function documents(): HasMany
    {
        return $this->hasMany(VehicleDocument::class);
    }
}
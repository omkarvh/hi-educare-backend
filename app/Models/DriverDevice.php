<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A phone a driver has signed in on.
 *
 * Revoking a row kills that handset's Sanctum tokens, which is what makes a
 * departing driver's access end in one click instead of a password rotation
 * nobody remembers to do.
 */
class DriverDevice extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'transport_driver_id',
        'device_uuid',
        'platform',
        'model',
        'app_version',
        'fcm_token',
        'last_seen_at',
        'last_heartbeat_at',
        'health_json',
        'revoked_at',
        'revoked_reason',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'last_heartbeat_at' => 'datetime',
        'revoked_at' => 'datetime',
        'health_json' => 'array',
    ];

    public function driver()
    {
        return $this->belongsTo(TransportDriver::class, 'transport_driver_id');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function scopeActive($query)
    {
        return $query->whereNull('revoked_at');
    }
}

<?php

namespace App\Models\School;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use App\Models\School;

class BiometricDevice extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'name',
        'ip_address',
        'port',
        'serial_number',
        'direction',
        'status',
        'last_synced_at',
        'api_token',
        'push_mode',
        'stream_key',
        'rtmp_server_url',
        'is_attendance',
        'is_monitoring',
        'last_heartbeat_at',
        'faces_loaded',
        'detection_fps',
    ];

    protected $hidden = [
        'api_token',
    ];

    protected $casts = [
        'last_synced_at' => 'datetime',
        'last_heartbeat_at' => 'datetime',
        'port' => 'integer',
        'is_attendance' => 'boolean',
        'is_monitoring' => 'boolean',
        'faces_loaded' => 'integer',
        'detection_fps' => 'float',
    ];

    public function school(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function users(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BiometricDeviceUser::class);
    }

    /**
     * Check if the device is online.
     * For camera devices: uses last_heartbeat_at (Go orchestrator pings every 60s).
     * For agent/push devices: uses last_synced_at.
     */
    public function getIsOnlineAttribute(): bool
    {
        if ($this->push_mode === 'camera') {
            if (!$this->last_heartbeat_at) {
                return false;
            }
            return $this->last_heartbeat_at->diffInMinutes(now()) < 3;
        }

        if (!$this->last_synced_at) {
            return false;
        }
        return $this->last_synced_at->diffInMinutes(now()) < 5;
    }

    /**
     * Generate a new unique Stream Key for this camera device.
     */
    public function generateStreamKey(): string
    {
        $schoolPrefix = 'sch' . $this->school_id;
        $randomHash = Str::random(12);
        $key = strtolower("{$schoolPrefix}_{$randomHash}");
        $this->update(['stream_key' => $key]);
        return $key;
    }

    /**
     * Generate a new unique API token for this device.
     */
    public function generateApiToken(): string
    {
        $token = Str::random(64);
        $this->update(['api_token' => $token]);
        return $token;
    }
}

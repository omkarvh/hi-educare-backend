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
        'allowed_ips',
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
        'protocol',
        'brand',
        'enroll_sync_enabled',
        'last_error',
        'last_command_at',
        // CCTV module (Slice 2) — scope + parent-viewing policy.
        'school_class_id',
        'section_id',
        'location',
        'zone',
        'is_cctv_enabled',
        'is_parent_viewable',
        'parent_view_start',
        'parent_view_end',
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
        'enroll_sync_enabled' => 'boolean',
        'last_command_at' => 'datetime',
        'is_cctv_enabled' => 'boolean',
        'is_parent_viewable' => 'boolean',
        // parent_view_start/end stay raw "HH:MM:SS" strings on purpose: casting a
        // TIME column to datetime would glue today's server date onto it, and the
        // window is evaluated against the SCHOOL's clock, not the server's.
    ];

    public function school(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function users(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(BiometricDeviceUser::class);
    }

    // ---------------------------------------------------------------------
    // CCTV module (Slice 2)
    //
    // A camera is one physical device with several duties. These accessors
    // describe only its CCTV duty — which room it covers and whether parents of
    // that room's class may watch it. Nothing here decides access; that is
    // CctvAccessService's single job. These are the facts it reads.
    // ---------------------------------------------------------------------

    /** The class this camera covers. NULL = common area (gate, corridor, field). */
    public function schoolClass(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\SchoolClass::class, 'school_class_id');
    }

    /** Optional finer scope within the class. */
    public function section(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(\App\Models\Section::class, 'section_id');
    }

    /** Only camera-type devices — the CCTV fleet. */
    public function scopeCameras($query)
    {
        return $query->where('push_mode', 'camera');
    }

    /** Cameras opted in to the CCTV module. */
    public function scopeCctvEnabled($query)
    {
        return $query->cameras()->where('is_cctv_enabled', true);
    }

    /** Best human label for a tile: the location if set, else the device name. */
    public function getCctvLabelAttribute(): string
    {
        return $this->location ?: $this->name;
    }

    /**
     * Is `$now` inside this camera's permitted parent-viewing window?
     *
     * `$now` MUST already be in the school's timezone — the caller owns that
     * conversion, because this model has no opinion about which school's clock
     * applies. An unset window means unrestricted (any time of day); the school
     * opting the camera in without setting hours is a deliberate choice, and the
     * other four gates (school switch, camera flag, class match, consent) still
     * apply.
     *
     * A window whose end is before its start is treated as crossing midnight,
     * so 22:00–06:00 behaves the way a boarding school would expect.
     */
    public function isWithinParentWindow(\Carbon\CarbonInterface $now): bool
    {
        if (!$this->parent_view_start || !$this->parent_view_end) {
            return true;
        }

        $current = $now->format('H:i:s');
        $start = $this->normaliseTime($this->parent_view_start);
        $end = $this->normaliseTime($this->parent_view_end);

        if ($start === $end) {
            return true;
        }

        return $start < $end
            ? ($current >= $start && $current <= $end)
            : ($current >= $start || $current <= $end);
    }

    /** "09:00 – 15:30", or null when the camera has no window set. */
    public function getParentWindowLabelAttribute(): ?string
    {
        if (!$this->parent_view_start || !$this->parent_view_end) {
            return null;
        }

        return substr($this->normaliseTime($this->parent_view_start), 0, 5)
            . ' – '
            . substr($this->normaliseTime($this->parent_view_end), 0, 5);
    }

    /** Accepts "09:00" or "09:00:00" from either a form post or the DB. */
    private function normaliseTime(string $value): string
    {
        return strlen($value) === 5 ? $value . ':00' : $value;
    }

    /**
     * The wire protocol this device speaks. Falls back to deriving from the
     * legacy push_mode for rows created before the `protocol` column existed.
     */
    public function getEffectiveProtocolAttribute(): string
    {
        if ($this->protocol) {
            return $this->protocol;
        }

        return match ($this->push_mode) {
            'push' => 'json_push',
            'camera' => 'camera',
            default => 'agent',
        };
    }

    /**
     * Check if the device is online.
     *
     * Each transport reports at a different cadence, so a single 5-minute rule
     * wrongly showed healthy agent devices (15-min sync interval) as offline.
     * The window now matches each mode's real heartbeat:
     *   - camera : last_heartbeat_at, orchestrator pings every 60s  → 3 min
     *   - agent  : last_synced_at,   agent syncs every 15 min       → 20 min
     *   - json_push / iclock : push in real time but can sit idle    → 15 min
     */
    public function getIsOnlineAttribute(): bool
    {
        $protocol = $this->effective_protocol;

        if ($protocol === 'camera') {
            return $this->last_heartbeat_at
                ? $this->last_heartbeat_at->diffInMinutes(now()) < 3
                : false;
        }

        if (!$this->last_synced_at) {
            return false;
        }

        $threshold = $protocol === 'agent' ? 20 : 15;

        return $this->last_synced_at->diffInMinutes(now()) < $threshold;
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

    /**
     * The public HLS manifest URL for this camera's live stream.
     *
     * Points at the MediaMTX HLS endpoint reverse-proxied under /live/ (the same
     * path the per-camera Live Monitor plays). Returns null when the camera has
     * no stream key configured. Centralised here so the CCTV wall, the monitor
     * and the authorised `watch` endpoint all resolve the stream identically.
     */
    public function hlsStreamUrl(): ?string
    {
        if (!$this->stream_key) {
            return null;
        }

        $host = parse_url($this->rtmp_server_url ?: config('app.url'), PHP_URL_HOST)
            ?: request()->getHost();

        return 'https://' . $host . '/live/' . $this->stream_key . '/index.m3u8';
    }
}

<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

/**
 * A bus driver, as a person with their own credentials.
 *
 * Authenticates with a GLOBALLY unique login_code plus a PIN. Because the code
 * is unique across every school, it resolves the tenant on its own — so the
 * login screen has no school field and the driver is never told the school's
 * email address (which is also the admin login identity).
 *
 * NOTE: do not add a booted() method here. BelongsToSchool defines booted() to
 * install SchoolScope; overriding it silently disables tenant scoping.
 */
class TransportDriver extends Authenticatable
{
    use HasFactory, HasApiTokens, SoftDeletes, BelongsToSchool;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_LEFT = 'left';

    public const STATUSES = [
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_SUSPENDED => 'Suspended',
        self::STATUS_LEFT => 'Left',
    ];

    /** Driver-app surface (§2.1). NULL on the driver = inherit the school setting. */
    public const APP_MODES = [
        'simple' => 'Simple — one Start/Stop button',
        'standard' => 'Standard — trip list, start/end',
        'full' => 'Full — student manifest & pickup marking',
    ];

    protected $fillable = [
        'school_id',
        'staff_id',
        'campus_worker_id',
        'vehicle_id',
        'name',
        'phone',
        'alt_phone',
        'photo_path',
        'login_code',
        'pin',
        'licence_number',
        'licence_expiry',
        'blood_group',
        'address',
        'emergency_contact',
        'status',
        'joined_on',
        'left_on',
        'enrolment_token',
        'enrolment_token_expires_at',
        'app_mode',
        'last_login_at',
        'note',
    ];

    protected $hidden = [
        'pin',
        'enrolment_token',
    ];

    protected $casts = [
        'pin' => 'hashed',
        'licence_expiry' => 'date',
        'joined_on' => 'date',
        'left_on' => 'date',
        'enrolment_token_expires_at' => 'datetime',
        'last_login_at' => 'datetime',
    ];

    /** The bus this driver normally drives (see the P1 vehicle_id migration). */
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function devices()
    {
        return $this->hasMany(DriverDevice::class);
    }

    public function activeDevices()
    {
        return $this->devices()->whereNull('revoked_at');
    }

    /**
     * Only an active driver may sign in. `suspended` and `left` both block, so
     * a driver who leaves goes dark as soon as the office updates their row —
     * no password rotation, no dependency on remembering which bus they had.
     */
    public function canSignIn(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function hasPin(): bool
    {
        return filled($this->getRawOriginal('pin'));
    }

    /**
     * Reserve a globally unique login code.
     *
     * Formatted NNNN-NNNN purely so it can be read off a card without losing
     * your place. Random rather than sequential: the code space is globally
     * enumerable by design, so predictable codes would let anyone who holds one
     * valid code guess its neighbours.
     */
    public static function generateLoginCode(): string
    {
        do {
            $code = sprintf('%04d-%04d', random_int(1000, 9999), random_int(0, 9999));
        } while (static::withoutGlobalScopes()->withTrashed()->where('login_code', $code)->exists());

        return $code;
    }

    /**
     * Issue a single-use enrolment token for the QR / setup link.
     *
     * Short-lived on purpose: it is displayed on an admin's screen and may be
     * printed, so it must not stay usable once the driver has set up.
     */
    public function issueEnrolmentToken(int $validHours = 24): string
    {
        $token = Str::random(48);

        $this->forceFill([
            'enrolment_token' => $token,
            'enrolment_token_expires_at' => now()->addHours($validHours),
        ])->save();

        return $token;
    }

    public function clearEnrolmentToken(): void
    {
        $this->forceFill([
            'enrolment_token' => null,
            'enrolment_token_expires_at' => null,
        ])->save();
    }

    public function enrolmentTokenIsValid(): bool
    {
        return filled($this->enrolment_token)
            && $this->enrolment_token_expires_at
            && $this->enrolment_token_expires_at->isFuture();
    }

    /** Per-driver override wins; otherwise the school default; otherwise `simple`. */
    public function effectiveAppMode(): string
    {
        if (filled($this->app_mode)) {
            return $this->app_mode;
        }

        return TransportSetting::forSchool($this->school_id)->driver_app_mode ?? 'simple';
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }
}

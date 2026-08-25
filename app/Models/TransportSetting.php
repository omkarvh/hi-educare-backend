<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Per-school transport / driver-app configuration.
 */
class TransportSetting extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'driver_app_mode',
        'legacy_driver_login',
        'driver_can_view_student_photo',
        'driver_can_view_guardian_phone',
    ];

    protected $casts = [
        'legacy_driver_login' => 'boolean',
        'driver_can_view_student_photo' => 'boolean',
        'driver_can_view_guardian_phone' => 'boolean',
    ];

    /**
     * Mirrors the schema defaults so an UNSAVED fallback instance behaves like a
     * saved row. Without these, forSchool() on a school that never opened the
     * settings page would report legacy_driver_login = null → false, and every
     * driver still on an old app build would be locked out on upgrade day.
     */
    protected $attributes = [
        'driver_app_mode' => 'simple',
        'legacy_driver_login' => true,
        'driver_can_view_student_photo' => true,
        'driver_can_view_guardian_phone' => true,
    ];

    /**
     * Settings for a school, falling back to an unsaved row carrying the schema
     * defaults. Never writes on read: the driver API calls this on every request
     * and must not create rows for schools that never opened the settings page.
     *
     * withoutGlobalScopes() because the driver API authenticates as a
     * TransportDriver, not a User — SchoolScope reads Auth::user()->school_id and
     * would find nothing to scope by, but an explicit where() is clearer than
     * relying on that.
     *
     * NOT memoised in a `static` array. Under Octane the worker process is
     * reused across requests, so a static cache would keep serving the old
     * driver_app_mode long after an admin changed it — the setting would appear
     * not to work until someone restarted the workers. This is one indexed
     * lookup on a unique key; correctness is worth far more than saving it.
     */
    public static function forSchool(int $schoolId): self
    {
        return static::withoutGlobalScopes()
            ->where('school_id', $schoolId)
            ->first()
            ?? new static(['school_id' => $schoolId]);
    }
}

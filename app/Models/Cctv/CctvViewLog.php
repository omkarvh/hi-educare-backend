<?php

declare(strict_types=1);

namespace App\Models\Cctv;

use App\Models\School\BiometricDevice;
use App\Models\Student;
use App\Models\User;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per authorised live-view session — who watched which camera, when,
 * for how long, from where.
 *
 * Written for EVERY viewer type, including school admins. The point of the log
 * is to answer "who has been looking at my child's classroom?", and an audit
 * that exempts the most privileged viewer answers nothing.
 *
 * DO NOT add a booted() method here — BelongsToSchool declares its own, and
 * overriding it silently kills the SchoolScope and the automatic school_id
 * (a cross-tenant leak with no error). See the note on SchoolClass.
 */
class CctvViewLog extends Model
{
    use BelongsToSchool;

    public const VIEWER_ADMIN = 'admin';
    public const VIEWER_STAFF = 'staff';
    public const VIEWER_PARENT = 'parent';

    protected $fillable = [
        'school_id',
        'device_id',
        'viewer_type',
        'viewer_id',
        'student_id',
        'started_at',
        'last_seen_at',
        'ended_at',
        'duration_seconds',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'started_at'       => 'datetime',
        'last_seen_at'     => 'datetime',
        'ended_at'         => 'datetime',
        'duration_seconds' => 'integer',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(BiometricDevice::class, 'device_id');
    }

    public function viewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'viewer_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Close the session, deriving the duration from the last credible signal.
     *
     * A browser tab that is closed or loses connectivity never sends a stop, so
     * falling back to last_seen_at (the client heartbeat) keeps an abandoned
     * session from being recorded as either zero-length or eternal.
     */
    public function close(?\Carbon\CarbonInterface $endedAt = null): void
    {
        $ended = $endedAt ?? $this->last_seen_at ?? now();

        $this->forceFill([
            'ended_at'         => $ended,
            'duration_seconds' => max(0, $this->started_at->diffInSeconds($ended)),
        ])->save();
    }

    /** Sessions with no end recorded yet — i.e. someone is (or was) watching. */
    public function scopeOpen($query)
    {
        return $query->whereNull('ended_at');
    }
}

<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LiveClass extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'school_id',
        'school_class_id',
        'section_id',
        'staff_id',
        'subject_id',
        'title',
        'start_time',
        'duration_minutes',
        'meeting_link',
        'description',
        'recording_link',
        'provider',
        'room_name',
        'status',
        'actual_start_time',
        'actual_end_time',
        'max_participants',
        'recurrence',
        'recurrence_end_date',
        'series_id',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'actual_start_time' => 'datetime',
        'actual_end_time' => 'datetime',
        'recurrence_end_date' => 'date',
    ];

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(LiveClassAttendance::class, 'live_class_id');
    }

    public function isLive(): bool
    {
        return $this->status === 'live';
    }

    public function isScheduled(): bool
    {
        return $this->status === 'scheduled';
    }

    public function isEnded(): bool
    {
        return $this->status === 'ended';
    }

    /**
     * Whether this class is one occurrence of a recurring series.
     */
    public function isRecurring(): bool
    {
        return ! empty($this->series_id);
    }

    /**
     * Get total students registered for this class & section.
     */
    public function getStudentCount(): int
    {
        $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();
        return Student::whereOnRoster($currentSessionId)->whereHas('sessions', function ($q) use ($currentSessionId) {
            $q->where('school_class_id', $this->school_class_id)
              ->where('section_id', $this->section_id);
            if ($currentSessionId) {
                $q->where('academic_session_id', $currentSessionId);
            }
        })->count();
    }

    /**
     * Get unique student count who attended this live class.
     */
    public function getUniqueAttendedCount(): int
    {
        return $this->attendances()->where('user_type', 'student')->distinct('user_id')->count('user_id');
    }
}
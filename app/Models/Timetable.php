<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Timetable extends Model
{
    use HasFactory, BelongsToSchool;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'section_id',
        'academic_session_id',
        'subject_id',
        'elective_group_name',
        'staff_id',
        'day_of_week',
        'time_slot_id', // <-- The correct, new field
        'room_number',
        'notes',
    ];

    /**
     * Get the subject for this timetable entry.
     */
    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * Get the teacher for this timetable entry.
     */
    public function teacher()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    /**
     * Get the time slot for this timetable entry.
     */
    public function timeSlot()
    {
        return $this->belongsTo(TimeSlot::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }
}

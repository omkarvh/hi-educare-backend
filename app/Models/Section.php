<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = ['name', 'school_class_id', 'school_id', 'coordinator_id'];

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    /**
     * The section in-charge / coordinator (a single staff member responsible
     * for this individual section). Distinct from the class-level coordinator
     * on SchoolClass, which oversees the whole grade.
     */
    public function coordinator()
    {
        return $this->belongsTo(Staff::class, 'coordinator_id');
    }

    /** Readable alias for {@see coordinator()} — the section in-charge. */
    public function inCharge()
    {
        return $this->belongsTo(Staff::class, 'coordinator_id');
    }

    /**
     * Get the class teacher(s) assigned to this section.
     * We treat the first assigned teacher in the section_subject_staff table as the primary class teacher for reporting.
     *
     * NOTE: this is *whichever subject teacher happens to sort first* — it is not
     * an appointment. For "who is responsible for this section" use
     * {@see primaryTeacher()}, which prefers the appointed in-charge.
     */
    public function classTeacher()
    {
        return $this->belongsToMany(Staff::class, 'section_subject_staff');
    }

    /**
     * The staff member to name as this section's teacher on reports and
     * rosters: the appointed section in-charge, else the class coordinator of
     * the parent class, else any subject teacher as a last resort.
     *
     * Eager-load `inCharge.user`, `schoolClass.coordinator.user` and
     * `classTeacher.user` before calling this in a loop.
     */
    public function primaryTeacher(): ?Staff
    {
        return $this->inCharge
            ?? $this->schoolClass?->coordinator
            ?? $this->classTeacher->first();
    }


    public function subjects()
    {
        return $this->belongsToMany(Subject::class, 'section_subject_staff');
    }

    // Returns only the subjects that are mandatory for everyone in this section
    public function compulsorySubjects()
    {
        return $this->belongsToMany(Subject::class, 'section_subject_staff')
            ->where('subjects.type', 'compulsory');
    }

    public function teachers()
    {
        return $this->belongsToMany(Staff::class, 'section_subject_staff');
    }

    public function liveClasses()
    {
        return $this->hasMany(LiveClass::class);
    }

    /**
     * The students that belong to the section for the effective academic year.
     *
     * Mirrors Student::currentSession(): when an AcademicContext pin is set
     * (session switcher) the roster resolves to that session's enrollment;
     * otherwise the original `is_current` behavior is byte-identical.
     */
    public function students()
    {
        $query = $this->belongsToMany(Student::class, 'student_session')
            // Specify the 'students' table for the status check
            ->where('students.status', 'active');

        $contextSessionId = \App\Support\AcademicContext::getSessionId();

        if ($contextSessionId) {
            return $query->wherePivot('academic_session_id', $contextSessionId);
        }

        return $query->whereHas('sessions.academicSession', fn($q) => $q->where('is_current', true));
    }
}

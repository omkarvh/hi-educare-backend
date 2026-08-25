<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Exam extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'academic_session_id',
        'name',
        'start_date',
        'end_date',
        'description',
        'status',
        'category',
        'contributes_to_report',
        'grading_only',
    ];


    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'contributes_to_report' => 'boolean',
        'grading_only' => 'boolean',
    ];
    /**
     * Scope to one academic session; pass null (ALL mode) to skip filtering.
     */
    public function scopeForSession($query, ?int $sessionId)
    {
        return $sessionId ? $query->where('academic_session_id', $sessionId) : $query;
    }

    /**
     * Get the academic session that this exam belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }
    /**
     * Get all of the schedules for the Exam.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function schedules()
    {
        return $this->hasMany(ExamSchedule::class);
    }

    /**
     * Declared class scope — which classes actually sit this exam.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function classes()
    {
        return $this->belongsToMany(SchoolClass::class, 'exam_classes')->withTimestamps();
    }

    /**
     * True when no scope has been declared, which means "every class".
     *
     * This is the back-compat rule the exam_classes table ships with: the table
     * is empty for every pre-existing exam, so they all keep behaving exactly as
     * they did before scope existed. Never treat an empty scope as "no classes".
     */
    public function appliesToAllClasses(): bool
    {
        // Prefer an eager-loaded relation so a list of exams costs one query,
        // not one per row.
        return $this->relationLoaded('classes')
            ? $this->classes->isEmpty()
            : $this->classes()->doesntExist();
    }

    /**
     * Scope: exams a given class sits — the query-side twin of appliesToClass().
     *
     * "No scope rows = every class" expressed in SQL, so read paths (parent app,
     * reports) enforce the same rule the admin screens do. While exam_classes is
     * empty this matches every exam, i.e. it is a no-op on existing data.
     */
    public function scopeVisibleToClass($query, ?int $classId)
    {
        return $query->where(function ($q) use ($classId) {
            $q->whereDoesntHave('classes')
                ->orWhereHas('classes', fn ($c) => $c->where('school_classes.id', $classId));
        });
    }

    /**
     * Is $classId in scope for this exam? Undeclared scope admits every class.
     */
    public function appliesToClass(?int $classId): bool
    {
        if ($classId === null) {
            return false;
        }

        if ($this->appliesToAllClasses()) {
            return true;
        }

        return $this->relationLoaded('classes')
            ? $this->classes->contains('id', $classId)
            : $this->classes()->where('school_classes.id', $classId)->exists();
    }

    /**
     * Get all mark distributions for this exam.
     */
    public function markDistributions()
    {
        return $this->hasMany(ExamMarkDistribution::class);
    }

    /**
     * Get all report card setups that include this exam.
     */
    public function reportCardSetups()
    {
        return $this->belongsToMany(ReportCardSetup::class, 'report_card_exams');
    }

    /**
     * Get all uploaded marksheets for this exam.
     */
    public function uploadedMarksheets()
    {
        return $this->hasMany(StudentUploadedMarksheet::class);
    }

    /**
     * Per-exam admit card release & lock configuration.
     */
    public function admitCardSetting()
    {
        return $this->hasOne(ExamAdmitCardSetting::class);
    }

    /**
     * Datesheet release records (per class, or one combined school-wide row).
     */
    public function datesheetPublications()
    {
        return $this->hasMany(DatesheetPublication::class);
    }

    /**
     * Result publication records (the gate for both result channels).
     */
    public function resultPublications()
    {
        return $this->hasMany(ExamResultPublication::class);
    }

    /**
     * Per-student withholding for this exam.
     */
    public function studentHolds()
    {
        return $this->hasMany(ExamStudentHold::class);
    }

    /**
     * Frozen result snapshots for this exam.
     */
    public function results()
    {
        return $this->hasMany(ExamResult::class);
    }
}

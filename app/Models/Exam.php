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

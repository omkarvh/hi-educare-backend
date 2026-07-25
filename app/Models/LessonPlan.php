<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class LessonPlan extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'lesson_plans';

    protected $fillable = [
        'school_id',
        'academic_session_id',
        'staff_id',
        'school_class_id',
        'section_id',
        'subject_id',
        'week_start_date',
        'week_end_date',
        'title',
        'learning_objectives',
        'teaching_methods',
        'teaching_aids',
        'homework_planned',
        'planned_periods',
        'resources_required',
        'chapter_names',
        'status',
        'revision_count',
        'submitted_at',
        'hod_id',
        'hod_action_at',
        'approved_by',
        'approved_at',
    ];

    /** Defaults so a new in-memory instance matches the DB column defaults. */
    protected $attributes = [
        'status'         => 'draft',
        'revision_count' => 0,
    ];

    protected $casts = [
        'week_start_date'  => 'date',
        'revision_count'   => 'integer',
        'week_end_date'    => 'date',
        'teaching_methods' => 'array',
        'teaching_aids'    => 'array',
        'submitted_at'     => 'datetime',
        'hod_action_at'    => 'datetime',
        'approved_at'      => 'datetime',
    ];

    // Relationships
    public function academicSession() { return $this->belongsTo(AcademicSession::class); }
    public function staff() { return $this->belongsTo(Staff::class); }
    public function schoolClass() { return $this->belongsTo(SchoolClass::class); }
    public function section() { return $this->belongsTo(Section::class); }
    public function subject() { return $this->belongsTo(Subject::class); }
    public function hod() { return $this->belongsTo(Staff::class, 'hod_id'); }
    public function approver() { return $this->belongsTo(Staff::class, 'approved_by'); }

    public function topics() { return $this->hasMany(LessonPlanTopic::class)->orderBy('sort_order'); }
    public function reviews() { return $this->hasMany(LessonPlanReview::class); }
    public function comments() { return $this->hasMany(LessonPlanComment::class); }
}

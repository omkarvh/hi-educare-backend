<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class OsmSession extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'osm_sessions';

    protected $fillable = [
        'school_id',
        'academic_session_id',
        'exam_id',
        'exam_type_id',
        'school_class_id',
        'section_id',
        'subject_id',
        'title',
        'total_marks',
        'status',
        'moderation_level',
        'evaluation_deadline',
        'allow_annotations',
        'anonymous_mode',
        'sync_to_report_card',
        'publish_to_parent',
        'created_by',
    ];

    protected $casts = [
        'total_marks'         => 'float',
        'evaluation_deadline' => 'datetime',
        'allow_annotations'   => 'boolean',
        'anonymous_mode'      => 'boolean',
        'sync_to_report_card' => 'boolean',
        'publish_to_parent'   => 'boolean',
        'moderation_level'    => 'integer',
    ];

    // Relationships
    public function academicSession() { return $this->belongsTo(AcademicSession::class); }
    public function exam() { return $this->belongsTo(Exam::class); }
    public function examType() { return $this->belongsTo(ExamType::class); }
    public function schoolClass() { return $this->belongsTo(SchoolClass::class); }
    public function section() { return $this->belongsTo(Section::class); }
    public function subject() { return $this->belongsTo(Subject::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function questions() { return $this->hasMany(OsmQuestion::class)->orderBy('sort_order'); }
    public function answerSheets() { return $this->hasMany(OsmAnswerSheet::class); }
    public function evaluatorAssignments() { return $this->hasMany(OsmEvaluatorAssignment::class); }

    // Computed helpers
    public function getEvaluatedCountAttribute(): int
    {
        return $this->answerSheets()->whereIn('status', ['evaluated', 'moderation', 'finalized'])->count();
    }

    public function getPendingCountAttribute(): int
    {
        return $this->answerSheets()->whereIn('status', ['pending', 'assigned', 'evaluating'])->count();
    }

    public function getProgressPercentageAttribute(): int
    {
        $total = $this->answerSheets()->count();

        return $total > 0 ? (int) round($this->evaluated_count / $total * 100) : 0;
    }
}

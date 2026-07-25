<?php

namespace App\Models;

use App\Enums\Assessment\AssessmentType;
use App\Enums\Assessment\ConductedVia;
use App\Enums\Assessment\Frequency;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class Assessment extends Model implements Auditable
{
    use HasFactory, BelongsToSchool, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'assessments';

    protected $fillable = [
        'school_id',
        'academic_session_id',
        'title',
        'type',
        'subject_id',
        'school_class_id',
        'section_id',
        'total_marks',
        'passing_marks',
        'weightage',
        'frequency',
        'conducted_via',
        'instructions',
        'created_by',
        'meta',
    ];

    protected $casts = [
        'type'          => AssessmentType::class,
        'frequency'     => Frequency::class,
        'conducted_via' => ConductedVia::class,
        'total_marks'   => 'float',
        'passing_marks' => 'float',
        'weightage'     => 'float',
        'meta'          => 'array',
    ];

    /**
     * Scope to one academic session; pass null (ALL mode) to skip filtering.
     */
    public function scopeForSession($query, ?int $sessionId)
    {
        return $sessionId ? $query->where('academic_session_id', $sessionId) : $query;
    }

    // Relationships
    public function academicSession() { return $this->belongsTo(AcademicSession::class); }
    public function subject() { return $this->belongsTo(Subject::class); }
    public function schoolClass() { return $this->belongsTo(SchoolClass::class); }
    public function section() { return $this->belongsTo(Section::class); }
    public function creator() { return $this->belongsTo(Staff::class, 'created_by'); }

    public function occurrences() { return $this->hasMany(AssessmentOccurrence::class)->orderBy('scheduled_date'); }

    /** Whole-class assessment (no specific section). */
    public function isWholeClass(): bool
    {
        return $this->section_id === null;
    }
}

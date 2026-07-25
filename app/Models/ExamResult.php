<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Immutable "result of record" snapshot. Written by ResultComputationService
 * (Phase 2). Corrections after lock create a new version rather than overwriting.
 */
class ExamResult extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'exam_id',
        'student_id',
        'school_class_id',
        'section_id',
        'version',
        'is_current',
        'revised_reason',
        'total_max',
        'total_obtained',
        'percentage',
        'overall_grade',
        'result_status',
        'division',
        'rank_total',
        'rank_weighted',
        'subjects_json',
        'published',
        'locked',
        'computed_at',
    ];

    protected $casts = [
        'is_current'     => 'boolean',
        'total_max'      => 'decimal:2',
        'total_obtained' => 'decimal:2',
        'percentage'     => 'decimal:2',
        'subjects_json'  => 'array',
        'published'      => 'boolean',
        'locked'         => 'boolean',
        'computed_at'    => 'datetime',
    ];

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_current', true);
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}

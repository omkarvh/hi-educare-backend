<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class AssessmentResult extends Model implements Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'assessment_results';

    protected $fillable = [
        'school_id',
        'assessment_occurrence_id',
        'student_id',
        'marks_obtained',
        'max_marks',
        'percentage',
        'attendance_status',
        'answer_sheet_path',
        'remarks',
        'graded_by',
        'meta',
    ];

    protected $casts = [
        'marks_obtained' => 'float',
        'max_marks'      => 'float',
        'percentage'     => 'float',
        'meta'           => 'array',
    ];

    /**
     * Recompute the denormalised `percentage` from the current marks. Call
     * this from the write path before saving so cross-test analytics never
     * recompute marks/total at read time.
     *
     * Not wired as a model `saving()` hook on purpose: BelongsToSchool already
     * uses the static booted() hook for its global scope, and overriding it
     * here would silently disable school scoping.
     */
    public function syncPercentage(): void
    {
        $this->percentage = ($this->marks_obtained !== null && $this->max_marks > 0)
            ? round($this->marks_obtained / $this->max_marks * 100, 2)
            : null;
    }

    // Relationships
    public function occurrence() { return $this->belongsTo(AssessmentOccurrence::class, 'assessment_occurrence_id'); }
    public function student() { return $this->belongsTo(Student::class); }
    public function grader() { return $this->belongsTo(Staff::class, 'graded_by'); }

    // Derived state (no status column — one source of truth lives on the occurrence)
    public function isEntered(): bool
    {
        return $this->marks_obtained !== null;
    }

    public function isAbsent(): bool
    {
        return $this->attendance_status === 'absent';
    }
}

<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A section of a paper.
 *
 * Every paper has at least one — the backfill gave existing papers an implicit
 * "Section 1" — so the engine has exactly one code path instead of branching
 * between "sectioned" and "flat" papers forever.
 *
 * `difficulty_blueprint` is what turns the difficulty tag from a label into
 * something structural: {"easy":10,"medium":5,"hard":5} means the assembler
 * picks WITHIN each band, so two students sitting a randomised variant get
 * papers with an identical difficulty profile even though the specific
 * questions differ.
 */
class OnlineExamSection extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id', 'online_exam_id', 'name', 'position', 'instructions_html',
        'duration_minutes', 'marks_per_question', 'negative_marks',
        'cutoff_percentage', 'is_optional', 'pick_count', 'difficulty_blueprint',
    ];

    protected $casts = [
        'position'             => 'integer',
        'duration_minutes'     => 'integer',
        'marks_per_question'   => 'float',
        'negative_marks'       => 'float',
        'cutoff_percentage'    => 'float',
        'is_optional'          => 'boolean',
        'pick_count'           => 'integer',
        'difficulty_blueprint' => 'array',
    ];

    public function exam()
    {
        return $this->belongsTo(OnlineExam::class, 'online_exam_id');
    }

    /** The pool of questions assigned to this section. */
    public function examQuestions()
    {
        return $this->hasMany(OnlineExamQuestion::class)->orderBy('position');
    }

    /** True when this section serves a random subset of its pool. */
    public function isRandomised(): bool
    {
        return $this->pick_count !== null || !empty($this->difficulty_blueprint);
    }

    /**
     * How many questions this section should serve.
     *
     * A blueprint's counts take precedence over `pick_count`; if neither is
     * set, the whole pool is served.
     */
    public function targetCount(): ?int
    {
        if (!empty($this->difficulty_blueprint)) {
            return (int) array_sum(array_map('intval', $this->difficulty_blueprint));
        }

        return $this->pick_count;
    }

    /** Whether this section has its own countdown, separate from the paper's. */
    public function isTimed(): bool
    {
        return $this->duration_minutes !== null && $this->duration_minutes > 0;
    }
}

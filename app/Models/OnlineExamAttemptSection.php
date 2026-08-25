<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One student's progress through one section of a paper.
 *
 * Exists so a section can have its own countdown and its own cutoff. `is_locked`
 * is what enforces a locked-navigation paper: once a section's timer runs out
 * the student cannot go back to it, which is the whole point of sectioned
 * timing in competitive-style papers.
 */
class OnlineExamAttemptSection extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id', 'online_exam_attempt_id', 'online_exam_section_id',
        'started_at', 'ended_at', 'score', 'max_score', 'is_locked', 'cutoff_met',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at'   => 'datetime',
        'score'      => 'float',
        'max_score'  => 'float',
        'is_locked'  => 'boolean',
        'cutoff_met' => 'boolean',
    ];

    public function attempt()
    {
        return $this->belongsTo(OnlineExamAttempt::class, 'online_exam_attempt_id');
    }

    public function section()
    {
        return $this->belongsTo(OnlineExamSection::class, 'online_exam_section_id');
    }

    public function percentage(): float
    {
        if (!$this->max_score) {
            return 0.0;
        }

        return round((float) $this->score / (float) $this->max_score * 100, 2);
    }
}

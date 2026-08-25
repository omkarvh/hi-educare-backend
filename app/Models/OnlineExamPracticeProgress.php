<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One student's history with one bank question in practice — how often they've
 * seen it, how often right, their current streak and a 0–100 mastery estimate.
 *
 * `streak` is signed: a positive run of correct answers, a negative run of
 * wrong ones. It is what the adaptive ladder reads to decide when to step a
 * topic up or down (§3.4f). `mastery` is the smoothed per-question signal the
 * next-question picker weights by.
 */
class OnlineExamPracticeProgress extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'online_exam_practice_progress';

    protected $fillable = [
        'school_id', 'student_id', 'question_bank_id', 'question_topic_id',
        'difficulty', 'seen_count', 'correct_count', 'streak', 'last_seen_at', 'mastery',
    ];

    protected $casts = [
        'seen_count'    => 'integer',
        'correct_count' => 'integer',
        'streak'        => 'integer',
        'last_seen_at'  => 'datetime',
        'mastery'       => 'float',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function question()
    {
        return $this->belongsTo(QuestionBank::class, 'question_bank_id');
    }
}

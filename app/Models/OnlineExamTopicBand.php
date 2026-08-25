<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Where the adaptive ladder currently stands for one student in one topic
 * (§3.4f): the difficulty band they are being served, and its ordinal.
 *
 * Held apart from the per-question progress table so the picker reads one small
 * indexed row per topic instead of aggregating a student's whole history on
 * every question.
 */
class OnlineExamTopicBand extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'online_exam_topic_bands';

    protected $fillable = [
        'school_id', 'student_id', 'question_topic_id', 'current_difficulty', 'ordinal', 'streak',
    ];

    protected $casts = [
        'ordinal' => 'integer',
        'streak'  => 'integer',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function topic()
    {
        return $this->belongsTo(QuestionTopic::class, 'question_topic_id');
    }
}

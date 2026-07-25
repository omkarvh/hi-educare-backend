<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OnlineExamAnswer extends Model
{
    use HasFactory;

    protected $fillable = [
        'online_exam_attempt_id', 'question_bank_id', 'submitted_answer', 'is_correct'
    ];

    public function attempt()
    {
        return $this->belongsTo(OnlineExamAttempt::class, 'online_exam_attempt_id');
    }

    /**
     * Defines the relationship to the QuestionBank.
     * Important for showing results correctly.
     */
    public function question()
    {
        return $this->belongsTo(QuestionBank::class, 'question_bank_id');
    }
}
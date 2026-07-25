<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OnlineExamAttempt extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id', 'online_exam_id', 'student_id', 'attempt_started_at',
        'attempt_ended_at', 'score', 'status'
    ];

    protected $casts = [
        'attempt_started_at' => 'datetime',
        'attempt_ended_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Defines the relationship to the OnlineExam.
     */
    public function exam()
    {
        return $this->belongsTo(OnlineExam::class, 'online_exam_id');
    }

    /**
     * Defines the relationship to the OnlineExamAnswers.
     * THIS WAS THE MISSING PIECE.
     */
    public function answers()
    {
        return $this->hasMany(OnlineExamAnswer::class);
    }
}
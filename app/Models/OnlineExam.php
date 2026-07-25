<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToSchool;
use Carbon\Carbon;

class OnlineExam extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_class_id',
        'section_id',
        'subject_id',
        'title',
        'duration_minutes',
        'start_time',
        'end_time',
        'total_marks',
        'passing_marks',
        'status',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];

    // Relationships
    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function questions()
    {
        return $this->belongsToMany(QuestionBank::class, 'online_exam_questions');
    }

    public function attempts()
    {
        return $this->hasMany(OnlineExamAttempt::class);
    }

    /**
     * Get the status of the exam dynamically.
     */
    public function getStatusAttribute($value)
    {
        $now = Carbon::now();
        if ($now->isBefore($this->start_time)) {
            return 'upcoming';
        } elseif ($now->isBetween($this->start_time, $this->end_time)) {
            return 'active';
        } else {
            return 'completed';
        }
    }
}
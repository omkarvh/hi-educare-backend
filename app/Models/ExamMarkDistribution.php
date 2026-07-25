<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamMarkDistribution extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'exam_id',
        'school_class_id',
        'subject_id',
        'exam_type_id',
        'max_marks',
        'passing_marks',
        'locked_at',
        'locked_by',
        'submitted_at',
        'submitted_by',
    ];

    protected $casts = [
        'locked_at'    => 'datetime',
        'submitted_at' => 'datetime',
    ];

    public function isLocked(): bool
    {
        return $this->locked_at !== null;
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    /**
     * Get the exam that this distribution belongs to.
     */
    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function examType()
    {
        return $this->belongsTo(ExamType::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }
}

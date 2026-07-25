<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamStudentHold extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'exam_id',
        'student_id',
        'scope',
        'reason',
        'held_by',
        'released_at',
        'released_by',
    ];

    protected $casts = [
        'released_at' => 'datetime',
    ];

    /** A hold is active until it is released. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('released_at');
    }

    /** Holds that apply to the given gate ('admit_card' or 'result'). */
    public function scopeForScope(Builder $query, string $scope): Builder
    {
        return $query->whereIn('scope', [$scope, 'both']);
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

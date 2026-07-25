<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentCocurricularGrade extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'student_id',
        'academic_session_id',
        'exam_id', // NEW: Term support
        'cocurricular_area_id',
        'grade',
        'remarks',
    ];

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * THE FIX IS HERE:
     * Defines the relationship to get the details of the Cocurricular Area.
     */
    public function cocurricularArea()
    {
        return $this->belongsTo(CocurricularArea::class);
    }
}

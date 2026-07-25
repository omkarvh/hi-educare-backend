<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentBehaviorRecord extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'student_id',
        'staff_id',
        'academic_session_id',
        'type',
        'title',
        'description',
        'action_taken',
        'record_date',
    ];

    protected $casts = [
        'record_date' => 'date',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function academicSession()
    {
        return $this->belongsTo(AcademicSession::class);
    }

    
}
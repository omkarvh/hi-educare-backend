<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentAttendance extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id',
        'student_id',
        'school_class_id',
        'section_id',
        'attendance_date',
        'status',
        'method',
        'remarks',
        'punch_in_time',
        'punch_out_time',
        'punch_in_biometric_log_id',
        'punch_out_biometric_log_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'attendance_date' => 'date',
        'punch_in_time' => 'datetime',
        'punch_out_time' => 'datetime',
    ];

    // Relationships
    public function student()
    {
        return $this->belongsTo(Student::class);
    }
    public function class()
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }
    public function section()
    {
        return $this->belongsTo(Section::class);
    }
}

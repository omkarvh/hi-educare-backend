<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentHealthProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'student_id',
        'allergies',
        'chronic_conditions',
        'regular_medications',
        'emergency_instructions',
        'special_needs',
        'family_doctor_name',
        'family_doctor_phone',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentHealthCheckup extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'student_id',
        'checkup_date',
        'height',
        'weight',
        'bmi',
        'vision_left',
        'vision_right',
        'dental_status',
        'general_health_status',
        'comments',
        'examined_by',
    ];

    protected $casts = [
        'checkup_date' => 'date',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentVaccination extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id',
        'student_id',
        'vaccine_name',
        'dose_number',
        'administered_date',
        'next_due_date',
        'administered_by',
        'notes',
    ];

    protected $casts = [
        'administered_date' => 'date',
        'next_due_date' => 'date',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class);
    }
}

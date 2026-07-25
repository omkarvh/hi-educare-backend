<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamSchedule extends Model
{
    use HasFactory, BelongsToSchool;
    protected $fillable = [
        'exam_id', 'school_class_id', 'subject_id', 'exam_date',
        'start_time', 'end_time', 'room_number',
    ];

    // Add this casts property
    protected $casts = [
        'exam_date' => 'datetime',
    ];


    public function subject() { return $this->belongsTo(Subject::class); }
    public function schoolClass() { return $this->belongsTo(SchoolClass::class); }
    public function exam() { return $this->belongsTo(Exam::class); }
}
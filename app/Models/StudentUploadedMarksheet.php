<?php

namespace App\Models;

use App\Traits\BelongsToSchool; // Assuming this trait is on the model
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentUploadedMarksheet extends Model
{
    use HasFactory, BelongsToSchool;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'student_id',
        'exam_id',
        'title',
        'file_path',
        'is_published',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'is_published' => 'boolean',
    ];
    
    // --- RELATIONSHIPS ---

    /**
     * Get the student that this marksheet belongs to.
     */
    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Get the exam that this marksheet is for.
     */
    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }
}
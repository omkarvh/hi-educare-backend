<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Homework extends Model implements Auditable 
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'homework';

    protected $fillable = [
        'school_id',
        'school_class_id',
        'section_id',
        'subject_id',
        'staff_id',
        'title',
        'description',
        'due_date',
        'file_path',
        'study_material_id',
    ];

    protected $casts = [
        'due_date' => 'date',
    ];

    // Relationships
    public function schoolClass() { return $this->belongsTo(SchoolClass::class); }
    public function section() { return $this->belongsTo(Section::class); }
    public function subject() { return $this->belongsTo(Subject::class); }
    public function staff() { return $this->belongsTo(Staff::class); }
    public function studyMaterial() { return $this->belongsTo(StudyMaterial::class); }

    /**
     * Get all of the submissions for the homework.
     * --- THIS IS THE MISSING FUNCTION ---
     */
    public function submissions()
    {
        return $this->hasMany(HomeworkSubmission::class);
    }
}
<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Syllabus extends Model implements \OwenIt\Auditing\Contracts\Auditable
{
    use HasFactory, BelongsToSchool;
    use \OwenIt\Auditing\Auditable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'syllabuses';

    protected $fillable = [
        'school_id', 'school_class_id', 'subject_id', 'parent_id', 'title', 'description', 'order'
    ];

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function parent()
    {
        return $this->belongsTo(Syllabus::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Syllabus::class, 'parent_id')->orderBy('order');
    }

    /**
     * Get all of the study materials for the syllabus topic.
     */
    public function studyMaterials()
    {
        return $this->hasMany(StudyMaterial::class);
    }
}
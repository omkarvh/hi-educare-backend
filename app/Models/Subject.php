<?php
namespace App\Models;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use HasFactory, BelongsToSchool;
    protected $fillable = ['name', 'subject_code', 'school_id', 'type', 'elective_group_name'];
    
    // Scopes to easily filter Compulsory vs Elective
    public function scopeCompulsory($query)
    {
        return $query->where('type', 'compulsory');
    }

    public function scopeElective($query)
    {
        return $query->where('type', 'elective');
    }

    public function assignedSections()
    {
        return $this->belongsToMany(Section::class, 'section_subject_staff');
    }

    public function assignedTeachers()
    {
        return $this->belongsToMany(Staff::class, 'section_subject_staff');
    }
    public function schoolClasses()
    {
        return $this->belongsToMany(SchoolClass::class, 'class_subject');
    }

    public function syllabuses()
    {
        return $this->hasMany(Syllabus::class);
    }    

}


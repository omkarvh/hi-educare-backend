<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Who a schedule is for: a class, optionally narrowed to one section.
 *
 * A null `section_id` means the WHOLE class — every section. That is the common
 * case ("Class 4, all sections, Friday") and modelling it as null rather than
 * as one row per section means adding a new section to a class does not
 * silently exclude it from an exam that was scheduled before it existed.
 */
class OnlineExamScheduleTarget extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id', 'online_exam_schedule_id', 'school_class_id', 'section_id',
    ];

    public function schedule()
    {
        return $this->belongsTo(OnlineExamSchedule::class, 'online_exam_schedule_id');
    }

    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function covers(?int $classId, ?int $sectionId): bool
    {
        if ((int) $this->school_class_id !== (int) $classId) {
            return false;
        }

        // Null section = the whole class.
        return $this->section_id === null || (int) $this->section_id === (int) $sectionId;
    }

    public function label(): string
    {
        $class = $this->schoolClass->name ?? 'Class';

        return $this->section_id
            ? $class . ' (' . ($this->section->name ?? '?') . ')'
            : $class . ' — all sections';
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class SectionSubjectStaff extends Pivot
{
    /**
     * ✅ THE FIX: Explicitly define the table name.
     * This tells Laravel to use the 'section_subject_staff' table instead of guessing 'section_subject_staffs'.
     */
    protected $table = 'section_subject_staff';

    /**
     * Indicates if the IDs are auto-incrementing.
     * Pivot tables typically do not have an auto-incrementing primary key.
     *
     * @var bool
     */
    public $incrementing = false;

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }
}
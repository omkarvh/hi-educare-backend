<?php

declare(strict_types=1);

namespace App\Apps\Tools\SeatingPlanner\Models;

use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * SeatingAllocation — one student assigned to one seat within a plan.
 *
 * Identity snapshots (roll/name/admission) are stored so a finalized plan keeps
 * printing the same details even if the student record changes later.
 */
class SeatingAllocation extends Model
{
    protected $table = 'apps_seating_allocations';

    protected $fillable = [
        'plan_id',
        'hall_id',
        'student_id',
        'class_id_snapshot',
        'section_id_snapshot',
        'roll_no_snapshot',
        'student_name_snapshot',
        'admission_no_snapshot',
        'row_no',
        'column_no',
        'position_no',
        'seat_no',
        'seat_label',
        'is_locked',
    ];

    protected $casts = [
        'row_no'      => 'integer',
        'column_no'   => 'integer',
        'position_no' => 'integer',
        'seat_no'     => 'integer',
        'is_locked'   => 'boolean',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SeatingPlan::class, 'plan_id');
    }

    public function hall(): BelongsTo
    {
        return $this->belongsTo(ExamHall::class, 'hall_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id_snapshot');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id_snapshot');
    }
}

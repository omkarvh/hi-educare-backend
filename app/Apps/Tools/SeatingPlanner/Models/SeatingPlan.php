<?php

declare(strict_types=1);

namespace App\Apps\Tools\SeatingPlanner\Models;

use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\User;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * SeatingPlan — one generated seating arrangement for an exam-day sitting.
 */
class SeatingPlan extends Model
{
    use BelongsToSchool;

    protected $table = 'apps_seating_plans';

    protected $fillable = [
        'school_id',
        'exam_id',
        'academic_session_id',
        'name',
        'sitting_date',
        'strategy',
        'seat_gap',
        'fill_order',
        'scope_json',
        'settings_json',
        'status',
        'total_students',
        'total_capacity',
        'generated_by',
        'finalized_by',
        'finalized_at',
    ];

    protected $casts = [
        'sitting_date'   => 'date',
        'seat_gap'       => 'integer',
        'scope_json'     => 'array',
        'settings_json'  => 'array',
        'total_students' => 'integer',
        'total_capacity' => 'integer',
        'finalized_at'   => 'datetime',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function academicSession(): BelongsTo
    {
        return $this->belongsTo(AcademicSession::class);
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function halls(): BelongsToMany
    {
        return $this->belongsToMany(ExamHall::class, 'apps_seating_plan_halls', 'plan_id', 'hall_id')
            ->withPivot(['capacity_override', 'sort_order'])
            ->orderBy('apps_seating_plan_halls.sort_order');
    }

    public function planHalls(): HasMany
    {
        return $this->hasMany(SeatingPlanHall::class, 'plan_id')->orderBy('sort_order');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(SeatingAllocation::class, 'plan_id');
    }

    public function invigilators(): HasMany
    {
        return $this->hasMany(SeatingInvigilator::class, 'plan_id');
    }

    public function isFinalized(): bool
    {
        return $this->status === 'finalized';
    }

    public function isGenerated(): bool
    {
        return $this->allocations()->exists();
    }
}

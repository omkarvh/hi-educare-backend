<?php

declare(strict_types=1);

namespace App\Apps\Tools\SeatingPlanner\Models;

use App\Models\Staff;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * SeatingInvigilator — a staff member on duty for a hall within a plan (Phase 4).
 */
class SeatingInvigilator extends Model
{
    protected $table = 'apps_seating_invigilators';

    protected $fillable = [
        'plan_id',
        'hall_id',
        'staff_id',
        'role',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SeatingPlan::class, 'plan_id');
    }

    public function hall(): BelongsTo
    {
        return $this->belongsTo(ExamHall::class, 'hall_id');
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }
}

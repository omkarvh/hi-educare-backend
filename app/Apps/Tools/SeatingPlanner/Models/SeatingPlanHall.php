<?php

declare(strict_types=1);

namespace App\Apps\Tools\SeatingPlanner\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * SeatingPlanHall — pivot row binding a hall (with optional capacity override)
 * to a plan. Not school-scoped directly: always reached through its plan, which
 * is school-scoped, and constrained by the cascade FK.
 */
class SeatingPlanHall extends Model
{
    protected $table = 'apps_seating_plan_halls';

    public $timestamps = false;

    protected $fillable = [
        'plan_id',
        'hall_id',
        'capacity_override',
        'sort_order',
    ];

    protected $casts = [
        'capacity_override' => 'integer',
        'sort_order'        => 'integer',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SeatingPlan::class, 'plan_id');
    }

    public function hall(): BelongsTo
    {
        return $this->belongsTo(ExamHall::class, 'hall_id');
    }

    public function effectiveCapacity(): int
    {
        return (int) ($this->capacity_override ?? optional($this->hall)->capacity ?? 0);
    }
}

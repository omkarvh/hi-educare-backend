<?php

declare(strict_types=1);

namespace App\Apps\Tools\SeatingPlanner\Models;

use App\Models\User;
use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ExamHall — a physical room available for exam seating.
 *
 * This is the tool's own registry: the core system has no room model
 * (exam_schedules.room_number is free text), so the Seating Arrangement
 * Generator owns it here.
 */
class ExamHall extends Model
{
    use BelongsToSchool;

    protected $table = 'apps_exam_halls';

    protected $fillable = [
        'school_id',
        'name',
        'code',
        'building',
        'floor',
        'rows',
        'columns',
        'seats_per_position',
        'capacity',
        'layout_json',
        'is_active',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'rows'               => 'integer',
        'columns'            => 'integer',
        'seats_per_position' => 'integer',
        'capacity'           => 'integer',
        'layout_json'        => 'array',
        'is_active'          => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Capacity derived from the grid dimensions, ignoring any stored value.
     */
    public function computedCapacity(): int
    {
        return max(0, $this->rows * $this->columns * max(1, $this->seats_per_position));
    }
}

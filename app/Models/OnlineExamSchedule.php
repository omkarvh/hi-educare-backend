<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One sitting of a paper: a window, plus who it is for.
 *
 * This is what breaks the "one exam = one class + one section = one window"
 * ceiling. The same paper can now run for 4A on Monday and 4B on Tuesday
 * without being duplicated — which also means their results are comparable,
 * because they are results on the same paper.
 */
class OnlineExamSchedule extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = [
        'school_id', 'online_exam_id', 'title', 'starts_at', 'ends_at',
        'duration_minutes', 'max_attempts', 'access_code', 'is_active',
    ];

    protected $casts = [
        'starts_at'        => 'datetime',
        'ends_at'          => 'datetime',
        'duration_minutes' => 'integer',
        'max_attempts'     => 'integer',
        'is_active'        => 'boolean',
    ];

    public function exam()
    {
        return $this->belongsTo(OnlineExam::class, 'online_exam_id');
    }

    public function targets()
    {
        return $this->hasMany(OnlineExamScheduleTarget::class);
    }

    public function attempts()
    {
        return $this->hasMany(OnlineExamAttempt::class);
    }

    public function isOpen(?Carbon $at = null): bool
    {
        $at ??= Carbon::now();

        return $this->is_active
            && $at->betweenIncluded($this->starts_at, $this->ends_at);
    }

    public function windowState(?Carbon $at = null): string
    {
        $at ??= Carbon::now();

        if ($at->isBefore($this->starts_at)) {
            return 'upcoming';
        }

        return $at->isAfter($this->ends_at) ? 'completed' : 'active';
    }

    /** Does this schedule cover the given class/section? */
    public function covers(?int $classId, ?int $sectionId): bool
    {
        if ($classId === null) {
            return false;
        }

        return $this->targets->contains(
            fn (OnlineExamScheduleTarget $t) => $t->covers($classId, $sectionId)
        );
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Schedules whose window contains now. */
    public function scopeOpen(Builder $query, ?Carbon $at = null): Builder
    {
        $at ??= Carbon::now();

        return $query->active()
            ->where('starts_at', '<=', $at)
            ->where('ends_at', '>=', $at);
    }

    /**
     * Schedules targeting this class/section — including whole-class targets,
     * which carry a null section_id.
     */
    public function scopeForStudent(Builder $query, ?int $classId, ?int $sectionId): Builder
    {
        return $query->whereHas('targets', function (Builder $q) use ($classId, $sectionId) {
            $q->where('school_class_id', $classId)
                ->where(function (Builder $inner) use ($sectionId) {
                    $inner->whereNull('section_id')->orWhere('section_id', $sectionId);
                });
        });
    }
}

<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A named collection of periods (time slots) — a "shift" / "timetable group".
 *
 * Classes point at a set via `school_classes.period_set_id`; a class with none
 * assigned follows the school's default set (see {@see forSchool()}). This is what
 * lets one school run e.g. a morning shift and an evening shift with different
 * period timings side by side.
 */
class PeriodSet extends Model
{
    use HasFactory, BelongsToSchool;

    protected $fillable = ['school_id', 'name', 'description', 'is_default', 'sort_order'];

    protected $casts = [
        'is_default' => 'boolean',
        'sort_order' => 'integer',
    ];

    /** The periods belonging to this set, in display order. */
    public function timeSlots()
    {
        return $this->hasMany(TimeSlot::class)->orderBy('sort_order')->orderBy('start_time');
    }

    /** Classes that follow this set. */
    public function schoolClasses()
    {
        return $this->hasMany(SchoolClass::class);
    }

    /** The school's default set (the fallback for classes with none assigned). */
    public static function defaultForSchool(int $schoolId): ?self
    {
        return static::where('school_id', $schoolId)->where('is_default', true)->first();
    }

    /**
     * The set a section's timetable should use: the section's class set, else the
     * school default. May be null on a fresh school that has no sets yet.
     */
    public static function forSection(Section $section): ?self
    {
        $class = $section->schoolClass;
        if ($class && $class->period_set_id && $class->periodSet) {
            return $class->periodSet;
        }
        return static::defaultForSchool($section->school_id);
    }

    /**
     * An ordered TimeSlot query for a section's shift. Filters to the resolved set;
     * falls back to the school's whole slot list only when no set exists yet
     * (fresh install before any set is created), preserving legacy behaviour.
     */
    public static function slotQueryForSection(Section $section)
    {
        $set = static::forSection($section);
        $query = TimeSlot::query()->orderBy('sort_order')->orderBy('start_time');

        return $set ? $query->where('period_set_id', $set->id) : $query;
    }
}

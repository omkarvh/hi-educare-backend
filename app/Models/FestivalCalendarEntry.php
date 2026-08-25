<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A festival a school can auto-greet on. Master rows carry school_id = null and
 * are shared by every school; a school's own days carry its school_id.
 *
 * Deliberately does NOT use BelongsToSchool — its SchoolScope would hide the
 * null-school master rows from schools (same reasoning as CardAsset). Scoping is
 * explicit via forSchool().
 */
class FestivalCalendarEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'name', 'slug', 'date', 'lunar_rule',
        'observed_dates', 'region', 'default_template_id', 'is_active',
    ];

    protected $casts = [
        'date'           => 'date',
        'observed_dates' => 'array',
        'is_active'      => 'boolean',
    ];

    public function defaultTemplate(): BelongsTo
    {
        return $this->belongsTo(ReadyTemplate::class, 'default_template_id');
    }

    /** Master (platform) rows visible to every school, plus this school's own. */
    public function scopeForSchool($query, int $schoolId)
    {
        return $query->where(function ($q) use ($schoolId) {
            $q->whereNull('school_id')->orWhere('school_id', $schoolId);
        });
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Whether this festival falls on $today. Movable festivals match an exact
     * date in observed_dates; fixed festivals match by month+day (any year).
     */
    public function fallsOn(CarbonInterface $today): bool
    {
        if (is_array($this->observed_dates) && $this->observed_dates) {
            return in_array($today->format('Y-m-d'), $this->observed_dates, true);
        }

        if ($this->date) {
            return $this->date->format('m-d') === $today->format('m-d');
        }

        return false;
    }
}

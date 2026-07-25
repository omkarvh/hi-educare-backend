<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class AcademicSession extends Model implements Auditable
{
    use HasFactory, BelongsToSchool, SoftDeletes, \OwenIt\Auditing\Auditable;

    /** Lifecycle statuses. */
    public const STATUS_DRAFT    = 'draft';
    public const STATUS_UPCOMING = 'upcoming';
    public const STATUS_ACTIVE   = 'active';
    public const STATUS_LOCKED   = 'locked';
    public const STATUS_ARCHIVED = 'archived';

    protected $fillable = [
        'school_id',
        'name',
        'start_date',
        'end_date',
        'is_current',
        'status',
        'is_locked',
        'code',
        'short_label',
        'sort_order',
        'locked_at',
        'locked_by',
        'created_by',
        'settings',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
        'is_current' => 'boolean',
        'is_locked'  => 'boolean',
        'locked_at'  => 'datetime',
        'settings'   => 'array',
    ];

    /**
     * Get all students linked to this academic session — *any* pivot status,
     * including exit states (promoted/graduated/left) kept for history.
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_session');
    }

    /**
     * The ROSTER of this year: students still actively enrolled in it.
     *
     * Only meaningful for the session in progress. For a year that has ended this
     * count collapses towards zero as students are promoted out of it, which is why
     * it must not be used to describe a past session — see {@see registeredStudents()}.
     */
    public function enrolledStudents(): BelongsToMany
    {
        return $this->students()->wherePivot('status', StudentSession::STATUS_ACTIVE);
    }

    /**
     * The REGISTER of this year: everyone who was enrolled in it, whatever became
     * of them since (promoted, graduated, left).
     *
     * This is the honest "how big was this year?" number, and the one any screen
     * that lists sessions should show — a closed year does not shrink just because
     * its students moved on.
     */
    public function registeredStudents(): BelongsToMany
    {
        return $this->students();
    }

    // ----------------------------------------------------------------- helpers

    /** Does the given date fall within this session's range? (mirrors FinancialYear::covers) */
    public function covers($date): bool
    {
        if (! $this->start_date || ! $this->end_date) {
            return false;
        }

        $date = Carbon::parse($date)->startOfDay();

        return $date->betweenIncluded(
            $this->start_date->copy()->startOfDay(),
            $this->end_date->copy()->endOfDay()
        );
    }

    /**
     * [start-of-day, end-of-day] Carbon pair for this session's date range,
     * or null when the session is undated. Used by Recipe-B screens that
     * scope session-less tables by date window.
     */
    public function dateWindow(): ?array
    {
        if (! $this->start_date || ! $this->end_date) {
            return null;
        }

        return [
            $this->start_date->copy()->startOfDay(),
            $this->end_date->copy()->endOfDay(),
        ];
    }

    /** A short display label, falling back to a derived form when not stored. */
    public function displayShortLabel(): string
    {
        if (! empty($this->short_label)) {
            return $this->short_label;
        }

        [, $short] = static::deriveCodeAndShort($this->name, $this->start_date, $this->end_date);

        return $short ?: (string) $this->name;
    }

    /** Whether the session is closed to back-dated edits (locked or archived). */
    public function isClosed(): bool
    {
        return $this->is_locked || $this->status === self::STATUS_ARCHIVED;
    }

    /**
     * Derive [code, short_label] from a name and/or a date range.
     * Pure string logic (safe to call from migrations) — no DB access.
     *
     * @return array{0:?string,1:?string}
     */
    public static function deriveCodeAndShort(?string $name, $startDate = null, $endDate = null): array
    {
        if ($startDate && $endDate) {
            $y1 = Carbon::parse($startDate)->year;
            $y2 = Carbon::parse($endDate)->year;
            if ($y1 === $y2) {
                return [(string) $y1, substr((string) $y1, -2)];
            }
            return [$y1 . '-' . $y2, substr((string) $y1, -2) . '-' . substr((string) $y2, -2)];
        }

        $name = (string) $name;
        if (preg_match('/(\d{4})\s*[\-\/]\s*(\d{4})/', $name, $m)) {
            return [$m[1] . '-' . $m[2], substr($m[1], -2) . '-' . substr($m[2], -2)];
        }
        if (preg_match('/(\d{4})\s*[\-\/]\s*(\d{2})(?!\d)/', $name, $m)) {
            return [$m[1] . '-' . substr($m[1], 0, 2) . $m[2], substr($m[1], -2) . '-' . $m[2]];
        }
        if (preg_match('/(\d{4})/', $name, $m)) {
            return [$m[1], substr($m[1], -2)];
        }

        return [null, null];
    }

    // ------------------------------------------------------------------ scopes

    public function scopeCurrent($query)
    {
        return $query->where('is_current', true);
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeArchived($query)
    {
        return $query->where('status', self::STATUS_ARCHIVED);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderByDesc('start_date');
    }
}

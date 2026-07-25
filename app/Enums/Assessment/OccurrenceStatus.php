<?php

namespace App\Enums\Assessment;

/**
 * Lifecycle of a single dated sitting. This is the ONLY source of truth for
 * whether results are visible to parents/students (visible iff Published).
 */
enum OccurrenceStatus: string
{
    case Scheduled = 'scheduled';
    case Open = 'open';
    case Grading = 'grading';
    case Published = 'published';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Scheduled',
            self::Open => 'Open',
            self::Grading => 'Grading',
            self::Published => 'Published',
            self::Cancelled => 'Cancelled',
        };
    }

    /** Marks for this sitting are visible to parents/students. */
    public function isPublished(): bool
    {
        return $this === self::Published;
    }

    /** Mark entry is locked (no further edits without an admin reopen). */
    public function isLocked(): bool
    {
        return in_array($this, [self::Published, self::Cancelled], true);
    }

    /** Bootstrap badge colour for status pills. */
    public function color(): string
    {
        return match ($this) {
            self::Scheduled => 'secondary',
            self::Open => 'info',
            self::Grading => 'warning',
            self::Published => 'success',
            self::Cancelled => 'danger',
        };
    }
}

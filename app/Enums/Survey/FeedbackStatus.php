<?php

namespace App\Enums\Survey;

/**
 * Triage lifecycle of a feedback action (a piece of feedback someone has decided
 * to act on). String-backed so new states never need a migration.
 *
 *   new         → flagged, nobody has looked yet
 *   reviewed    → read and acknowledged
 *   in_progress → someone is working on it
 *   actioned    → a concrete change/response was made (resolved)
 *   dismissed   → deliberately closed with no action (resolved)
 */
enum FeedbackStatus: string
{
    case New = 'new';
    case Reviewed = 'reviewed';
    case InProgress = 'in_progress';
    case Actioned = 'actioned';
    case Dismissed = 'dismissed';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Reviewed => 'Reviewed',
            self::InProgress => 'In progress',
            self::Actioned => 'Actioned',
            self::Dismissed => 'Dismissed',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'danger',
            self::Reviewed => 'info',
            self::InProgress => 'primary',
            self::Actioned => 'success',
            self::Dismissed => 'secondary',
        };
    }

    /** tpl-theme chip modifier for the status pill. */
    public function tplChip(): string
    {
        return match ($this) {
            self::New => 'is-red',
            self::Reviewed => 'is-blue',
            self::InProgress => 'is-indigo',
            self::Actioned => 'is-green',
            self::Dismissed => 'is-muted',
        };
    }

    /** A resolved action drops off the open board. */
    public function isResolved(): bool
    {
        return in_array($this, [self::Actioned, self::Dismissed], true);
    }

    /** @return array<string, string> value => label. */
    public static function options(): array
    {
        return array_reduce(
            self::cases(),
            fn (array $carry, self $case) => $carry + [$case->value => $case->label()],
            []
        );
    }
}

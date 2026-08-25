<?php

namespace App\Enums\Survey;

/**
 * Lifecycle of a survey. String-backed (stored as a plain column, cast at the
 * model layer) so new states never require a DB migration.
 *
 *   draft      → being built, invisible to respondents
 *   scheduled  → published but opens_at is in the future
 *   published  → open for responses
 *   closed     → no longer accepting responses (manually or past closes_at)
 *   archived   → hidden from default lists, kept for history/reports
 */
enum SurveyStatus: string
{
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Closed = 'closed';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Scheduled => 'Scheduled',
            self::Published => 'Published',
            self::Closed => 'Closed',
            self::Archived => 'Archived',
        };
    }

    /** Bootstrap/tpl badge colour token for the status pill. */
    public function color(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::Scheduled => 'info',
            self::Published => 'success',
            self::Closed => 'warning',
            self::Archived => 'dark',
        };
    }

    /** tpl-theme chip modifier for the status pill. */
    public function tplChip(): string
    {
        return match ($this) {
            self::Draft => 'is-muted',
            self::Scheduled => 'is-blue',
            self::Published => 'is-green',
            self::Closed => 'is-amber',
            self::Archived => 'is-muted',
        };
    }

    public function isOpen(): bool
    {
        return $this === self::Published;
    }

    /** @return array<string, string> value => label, for <select> options. */
    public static function options(): array
    {
        return array_reduce(
            self::cases(),
            fn (array $carry, self $case) => $carry + [$case->value => $case->label()],
            []
        );
    }
}

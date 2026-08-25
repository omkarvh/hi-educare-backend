<?php

namespace App\Enums\Survey;

/** Priority of a feedback action. String-backed. */
enum FeedbackPriority: string
{
    case Low = 'low';
    case Normal = 'normal';
    case High = 'high';
    case Urgent = 'urgent';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Low => 'secondary',
            self::Normal => 'info',
            self::High => 'warning',
            self::Urgent => 'danger',
        };
    }

    /** tpl-theme chip modifier for the priority pill. */
    public function tplChip(): string
    {
        return match ($this) {
            self::Low => 'is-muted',
            self::Normal => 'is-blue',
            self::High => 'is-amber',
            self::Urgent => 'is-red',
        };
    }

    public function weight(): int
    {
        return match ($this) {
            self::Urgent => 4,
            self::High => 3,
            self::Normal => 2,
            self::Low => 1,
        };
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

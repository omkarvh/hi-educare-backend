<?php

namespace App\Enums\Survey;

/**
 * Who a survey is aimed at.
 *
 *   internal → logged-in school users resolved from survey_targets (P0)
 *   public   → anyone with the tokenised link, no login (P3)
 *   mixed    → both channels (P3)
 *
 * Stored as a plain string; the `public`/`mixed` code paths are gated off in P0
 * but the column exists now so nothing is retrofitted later.
 */
enum AudienceType: string
{
    case Internal = 'internal';
    case Public = 'public';
    case Mixed = 'mixed';

    public function label(): string
    {
        return match ($this) {
            self::Internal => 'Internal (app / panel users)',
            self::Public => 'Public link',
            self::Mixed => 'Internal + public link',
        };
    }

    public function hasPublicChannel(): bool
    {
        return $this !== self::Internal;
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

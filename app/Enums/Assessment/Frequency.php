<?php

namespace App\Enums\Assessment;

use Carbon\CarbonInterface;

/**
 * Recurrence cadence for an assessment. The next sitting's date is derived
 * here (no RRULE library); `Custom`/`Once` produce no automatic next date.
 */
enum Frequency: string
{
    case Once = 'once';
    case Weekly = 'weekly';
    case Fortnightly = 'fortnightly';
    case Monthly = 'monthly';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Once => 'One-off',
            self::Weekly => 'Weekly',
            self::Fortnightly => 'Fortnightly',
            self::Monthly => 'Monthly',
            self::Custom => 'Custom',
        };
    }

    public function isRecurring(): bool
    {
        return in_array($this, [self::Weekly, self::Fortnightly, self::Monthly], true);
    }

    /**
     * Compute the next sitting date from a given date, or null when the
     * frequency does not auto-recur (Once / Custom).
     */
    public function nextDate(CarbonInterface $from): ?CarbonInterface
    {
        return match ($this) {
            self::Weekly => $from->copy()->addWeek(),
            self::Fortnightly => $from->copy()->addWeeks(2),
            self::Monthly => $from->copy()->addMonthNoOverflow(),
            self::Once, self::Custom => null,
        };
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

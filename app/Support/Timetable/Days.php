<?php

namespace App\Support\Timetable;

/**
 * Single source of truth for the timetable working week.
 *
 * Previously the day list was hard-coded separately in the admin builder, the
 * parent web view, and the mobile APIs — and they had already drifted (admin
 * used Mon–Sat while the parent view rendered an always-empty Sunday column).
 * Every timetable surface should reference this class instead.
 */
class Days
{
    /**
     * Ordered working days, matching what the timetable builder allows.
     *
     * @var string[]
     */
    public const ALL = [
        'Monday',
        'Tuesday',
        'Wednesday',
        'Thursday',
        'Friday',
        'Saturday',
    ];

    /**
     * @return string[]
     */
    public static function all(): array
    {
        return self::ALL;
    }

    /**
     * Whether a given day string is a recognised working day.
     */
    public static function isValid(?string $day): bool
    {
        return $day !== null && in_array($day, self::ALL, true);
    }

    /**
     * Validation rule fragment for `day_of_week` inputs, e.g. "in:Monday,Tuesday,...".
     */
    public static function inRule(): string
    {
        return 'in:' . implode(',', self::ALL);
    }
}

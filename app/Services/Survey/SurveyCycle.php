<?php

namespace App\Services\Survey;

use Illuminate\Support\Carbon;

/**
 * Recurrence maths for feedback forms (P3). A recurring survey re-opens once per
 * period, and every period is stamped with a stable `cycle_key` so responses and
 * report snapshots stay comparable across cycles (e.g. term-1 vs term-2 CSAT).
 *
 * Kept deliberately date-based (no school-term config) so it is deterministic in
 * cron: weekly / monthly / quarterly / yearly.
 */
class SurveyCycle
{
    /** @var array<string, string> value => label */
    public const FREQUENCIES = [
        'weekly'    => 'Every week',
        'monthly'   => 'Every month',
        'quarterly' => 'Every quarter',
        'yearly'    => 'Every year',
    ];

    /** A stable key identifying the period $date falls in, for the given frequency. */
    public static function cycleKey(string $freq, Carbon $date): string
    {
        return match ($freq) {
            'weekly'    => $date->format('o-\WW'),        // 2026-W30 (ISO week)
            'monthly'   => $date->format('Y-m'),          // 2026-07
            'quarterly' => $date->year . '-Q' . $date->quarter, // 2026-Q3
            'yearly'    => $date->format('Y'),            // 2026
            default     => $date->format('Y-m-d'),
        };
    }

    /** The instant the NEXT period begins after $from — i.e. when to open a new cycle. */
    public static function nextRunAt(string $freq, Carbon $from): Carbon
    {
        return match ($freq) {
            'weekly'    => $from->copy()->startOfWeek()->addWeek(),
            'monthly'   => $from->copy()->startOfMonth()->addMonth(),
            'quarterly' => $from->copy()->startOfQuarter()->addQuarter(),
            'yearly'    => $from->copy()->startOfYear()->addYear(),
            default     => $from->copy()->addDay(),
        };
    }

    public static function isValidFrequency(?string $freq): bool
    {
        return $freq !== null && array_key_exists($freq, self::FREQUENCIES);
    }

    public static function label(string $freq): string
    {
        return self::FREQUENCIES[$freq] ?? ucfirst($freq);
    }
}

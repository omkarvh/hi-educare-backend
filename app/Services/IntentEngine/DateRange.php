<?php

declare(strict_types=1);

namespace App\Services\IntentEngine;

use Carbon\Carbon;

/**
 * Value object representing a date range extracted from user input.
 */
final class DateRange
{
    public function __construct(
        public readonly Carbon $start,
        public readonly Carbon $end,
        public readonly string $label,
    ) {}

    public static function today(): self
    {
        return new self(Carbon::today(), Carbon::today()->endOfDay(), 'Today');
    }

    public static function thisWeek(): self
    {
        return new self(Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek(), 'This Week');
    }

    public static function thisMonth(): self
    {
        return new self(Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth(), 'This Month');
    }

    public static function lastMonth(): self
    {
        $start = Carbon::now()->subMonth()->startOfMonth();
        $end = Carbon::now()->subMonth()->endOfMonth();

        return new self($start, $end, 'Last Month');
    }

    public static function lastNDays(int $days): self
    {
        return new self(Carbon::now()->subDays($days)->startOfDay(), Carbon::now()->endOfDay(), "Last {$days} Days");
    }

    public static function thisYear(): self
    {
        return new self(Carbon::now()->startOfYear(), Carbon::now()->endOfYear(), 'This Year');
    }

    public function formatForDisplay(): string
    {
        if ($this->start->isSameDay($this->end)) {
            return $this->start->format('d M Y');
        }

        return $this->start->format('d M Y') . ' — ' . $this->end->format('d M Y');
    }
}

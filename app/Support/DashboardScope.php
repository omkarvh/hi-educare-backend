<?php

namespace App\Support;

use App\Models\AcademicSession;
use Carbon\Carbon;

/**
 * DashboardScope — what "now" means on a dashboard.
 *
 * Every dashboard widget is written around today: present today, collected this
 * month, the last 15 days of fees. That is exactly right while the panel shows
 * the running session, and meaningless the moment a user pins 2025-26 — today
 * is not inside that year, so a "today" query either returns nothing or, worse,
 * silently reports the live year's numbers under a historical banner.
 *
 * This resolver answers one question — is today inside the effective session's
 * window? — and hands the dashboards a period to work with:
 *
 *   - NOT scoped (the normal case, including an explicit pin of the running
 *     session): every accessor returns today / this month, so Live output stays
 *     byte-identical and no query plan changes.
 *   - Scoped (a past or upcoming session is pinned): "today" becomes the last
 *     day of that session and "this month" becomes the whole session window, so
 *     the cards describe the year the user asked to see.
 *
 * Widgets with no session axis at all (staff attendance, library issues) stay
 * live and say so — see `isScoped()` in the blades.
 */
class DashboardScope
{
    private function __construct(
        public readonly ?int $sessionId,
        public readonly ?Carbon $start,
        public readonly ?Carbon $end,
        public readonly bool $scoped,
        public readonly ?string $label,
    ) {
    }

    /**
     * Resolve the scope for the current request from the academic context.
     */
    public static function resolve(): self
    {
        $session = AcademicContext::effectiveSession();
        $window  = $session?->dateWindow();

        if (! $session || ! $window) {
            // No session, or an undated one: nothing to scope by.
            return new self(AcademicContext::effectiveId(), null, null, false, $session?->displayShortLabel());
        }

        [$start, $end] = $window;

        // The pin only changes the dashboard when the pinned year does not
        // contain today. Pinning the running session must stay a no-op.
        $scoped = today()->lt($start) || today()->gt($end);

        return new self($session->id, $start, $end, $scoped, $session->displayShortLabel());
    }

    /** The session id strictly-scoped (Recipe A) widgets should filter on. */
    public function sessionId(): ?int
    {
        return $this->sessionId;
    }

    /** True when the dashboard is describing a session other than the live one. */
    public function isScoped(): bool
    {
        return $this->scoped;
    }

    /** Short session label for card text, e.g. "2025-26". */
    public function label(): ?string
    {
        return $this->label;
    }

    /**
     * The date that stands in for "today": today itself when live, otherwise
     * the last day of the pinned session (or its first day for a session that
     * has not started yet).
     */
    public function anchor(): Carbon
    {
        if (! $this->scoped) {
            return today();
        }

        return today()->gt($this->end)
            ? $this->end->copy()->startOfDay()
            : $this->start->copy()->startOfDay();
    }

    /** Start of the reporting period: this month, or the session window. */
    public function periodStart(): Carbon
    {
        return $this->scoped ? $this->start->copy() : now()->startOfMonth();
    }

    /** End of the reporting period: now, or the end of the session window. */
    public function periodEnd(): Carbon
    {
        return $this->scoped ? $this->end->copy() : now()->endOfDay();
    }

    /** Human label for the reporting period, for card captions. */
    public function periodLabel(): string
    {
        return $this->scoped ? "in {$this->label}" : 'This Month';
    }

    /** Human label for anchor-day widgets ("Today" vs the pinned date). */
    public function dayLabel(): string
    {
        return $this->scoped ? $this->anchor()->format('d M Y') : 'Today';
    }

    /**
     * Constrain a query's date column to the reporting period.
     * Live mode keeps the original ">= start of month" shape.
     *
     * Accepts a query builder or a relation (both answer where/whereBetween).
     */
    public function period(mixed $query, string $column): mixed
    {
        return $this->scoped
            ? $query->whereBetween($column, [$this->periodStart(), $this->periodEnd()])
            : $query->where($column, '>=', $this->periodStart());
    }

    /**
     * Constrain a query's date column to the whole session window.
     * A no-op when the dashboard is live (nothing to narrow to).
     */
    public function window(mixed $query, string $column): mixed
    {
        return $this->scoped
            ? $query->whereBetween($column, [$this->start, $this->end])
            : $query;
    }

    /**
     * The trailing series of days a chart should plot: the last $days up to
     * today when live, and the last $days of the pinned session otherwise.
     *
     * @return array<int, string> Y-m-d dates, oldest first
     */
    public function chartDays(int $days): array
    {
        $endDate = $this->anchor();
        $dates = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $dates[] = $endDate->copy()->subDays($i)->format('Y-m-d');
        }

        return $dates;
    }

    /** The session model, when one is resolved. */
    public function session(): ?AcademicSession
    {
        return $this->sessionId ? AcademicSession::find($this->sessionId) : null;
    }
}

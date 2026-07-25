<?php

declare(strict_types=1);

namespace App\Services\Fees;

use App\Support\AcademicContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Session-window scoping for fee data (Recipe B — fee tables have no session
 * FK yet, so "this session's fees" means "fee groups with at least one item
 * whose due_date falls inside the effective session's date window").
 *
 * Group-level on purpose: a group with any in-window item is shown COMPLETE,
 * so sub-totals and paid counts stay truthful and edge-dated items (e.g.
 * installments dated just before the session starts) aren't split off.
 *
 * DISPLAY-ONLY by contract: callers use it to filter what a screen shows,
 * never what can be collected or how money is computed. When Recipe C² adds
 * a real academic_session_id to fee tables, this service is the single place
 * to swap the window rule for the FK.
 */
class FeeSessionScope
{
    public const REQUEST_KEY = 'fees_scope';

    /** Did the request opt into the session-scoped fee view? */
    public function requested(\Illuminate\Http\Request $request): bool
    {
        return $request->query(self::REQUEST_KEY) === 'session';
    }

    /**
     * Filter LOADED StudentFee groups (items relation must be loaded) down to
     * those with at least one item due inside the window.
     *
     * @param  Collection $groups  Collection of StudentFee models with ->items
     * @param  array|null $window  [start, end] Carbon pair; defaults to the
     *                             effective session's window. Null ⇒ no-op.
     * @return array{0: Collection, 1: int} [kept groups, hidden group count]
     */
    public function filterGroups(Collection $groups, ?array $window = null): array
    {
        $window ??= AcademicContext::effectiveWindow();
        if (!$window) {
            return [$groups, 0];
        }

        $kept = $groups->filter(
            fn ($fee) => $fee->items->contains(
                fn ($item) => $item->due_date
                    && Carbon::parse($item->due_date)->betweenIncluded($window[0], $window[1])
            )
        )->values();

        return [$kept, $groups->count() - $kept->count()];
    }

    /**
     * Query-level equivalent for report/list screens that shouldn't load the
     * full ledger: constrain a StudentFee (or relation) query to groups having
     * at least one item due inside the window. No-op when there is no window.
     *
     * @param  \Illuminate\Contracts\Database\Eloquent\Builder $query
     * @param  array|null $window  Defaults to the effective session's window.
     */
    public function constrainQuery($query, ?array $window = null)
    {
        $window ??= AcademicContext::effectiveWindow();

        return $window
            ? $query->whereHas('items', fn ($q) => $q->whereBetween('due_date', $window))
            : $query;
    }
}

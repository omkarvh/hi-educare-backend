<?php

namespace App\Services\Academic;

use App\Models\AcademicSession;
use App\Scopes\SchoolScope;
use App\Support\AcademicContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * AcademicYearService — the single source of truth for "which academic session
 * are we in?" and the only sanctioned way to switch it.
 *
 * This mirrors the proven accounting pattern (AccountingService::resolveFinancialYear):
 * resolve a session, fall back sensibly, and never silently hand back an
 * ambiguous/zero state. It honours an in-request override set via
 * {@see AcademicContext} (used by report screens that view past sessions).
 *
 * Phase 0 resolution order:
 *   1. AcademicContext override (a specific historical session), else
 *   2. the school's `is_current = true` session, else
 *   3. the most recent session (last-resort fallback).
 *
 * (Phase 1 will add date-range resolution once sessions carry start/end dates.)
 *
 * Registered as a request-scoped binding (see AppServiceProvider) so the
 * per-request memo is shared within a request but never leaks across queue jobs.
 */
class AcademicYearService
{
    /** Per-request memo, keyed by "schoolId|overrideId". */
    protected array $cache = [];

    /**
     * Resolve the active session for a school, or null if it has none.
     *
     * @param int|string|null $schoolId When null, resolves from the authenticated user.
     *        Accepts a string because some MySQL drivers (emulated prepares) return
     *        integer columns as strings; resolveSchoolId() normalises it to ?int.
     */
    public function currentOrNull(int|string|null $schoolId = null): ?AcademicSession
    {
        $schoolId = $this->resolveSchoolId($schoolId);
        $overrideId = AcademicContext::getSessionId();
        $key = ($schoolId ?? 'global') . '|' . ($overrideId ?? 'current');

        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }

        if ($overrideId) {
            $session = $this->query($schoolId)->whereKey($overrideId)->first();
        } else {
            // is_current (the explicit admin choice) wins; then a date-range match
            // (once sessions carry dates); then the most recent session as a last resort.
            $session = $this->query($schoolId)->where('is_current', true)->first()
                ?? $this->resolveByDate(Carbon::today(), $schoolId)
                ?? $this->query($schoolId)->orderByDesc('id')->first();
        }

        return $this->cache[$key] = $session;
    }

    /**
     * The session whose date range contains $date, or null. Used as a fallback
     * by currentOrNull() and available for explicit date-based lookups.
     */
    public function resolveByDate(Carbon $date, int|string|null $schoolId = null): ?AcademicSession
    {
        $schoolId = $this->resolveSchoolId($schoolId);

        return $this->query($schoolId)
            ->whereNotNull('start_date')
            ->whereNotNull('end_date')
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->orderByDesc('start_date')
            ->first();
    }

    /**
     * Resolve the active session for a school, or throw if it has none.
     * Use this when downstream code cannot meaningfully proceed without one.
     *
     * @throws NoCurrentSessionException
     */
    public function current(int|string|null $schoolId = null): AcademicSession
    {
        return $this->currentOrNull($schoolId)
            ?? throw new NoCurrentSessionException(
                'No academic session is configured for this school. '
                . 'Please create one under Academics → Sessions before continuing.'
            );
    }

    /** Convenience: the active session id, or null. */
    public function currentId(int|string|null $schoolId = null): ?int
    {
        return $this->currentOrNull($schoolId)?->id;
    }

    /**
     * Make $session the school's single current session, atomically.
     * This is the ONLY sanctioned way to switch the current year — it guarantees
     * the "exactly one current per school" invariant and busts the memo.
     */
    public function setCurrent(AcademicSession $session): AcademicSession
    {
        DB::transaction(function () use ($session) {
            $this->rawQuery($session->school_id)
                ->where('id', '!=', $session->id)
                ->update(['is_current' => false]);

            // Save the target via the model (not a bulk update) so the switch is
            // captured in the audit trail with the acting user (L12). The bulk
            // demotion of the others is an implied flag flip and isn't audited per-row.
            $session->forceFill(['is_current' => true])->save();
        });

        $this->flush();

        return $session;
    }

    /**
     * Guarantee exactly one current session for a school, repairing if needed.
     *
     * @return string One of: 'ok', 'fixed-zero', 'fixed-multiple', 'no-sessions'.
     */
    public function repairSchool(int $schoolId, bool $dryRun = false): string
    {
        $sessions = $this->rawQuery($schoolId)->orderByDesc('id')->get();

        if ($sessions->isEmpty()) {
            return 'no-sessions';
        }

        $currents = $sessions->where('is_current', true);
        if ($currents->count() === 1) {
            return 'ok';
        }

        $action = $currents->isEmpty() ? 'fixed-zero' : 'fixed-multiple';

        if (! $dryRun) {
            // Keep the most recent already-current session; otherwise the most
            // recent session overall ($sessions is ordered newest-first).
            $keep = $currents->first() ?? $sessions->first();

            DB::transaction(function () use ($schoolId, $keep) {
                $this->rawQuery($schoolId)->update(['is_current' => false]);
                $this->rawQuery($schoolId)->whereKey($keep->id)->update(['is_current' => true]);
            });

            $this->flush();
        }

        return $action;
    }

    /** Clear the per-request memo. */
    public function flush(): void
    {
        $this->cache = [];
    }

    // ----------------------------------------------------------------- internals

    /**
     * Base query for a school. When a school id is known we bypass the global
     * SchoolScope and filter explicitly, so this works identically in web,
     * console (no auth) and queue contexts.
     */
    protected function query(?int $schoolId)
    {
        return $schoolId !== null
            ? $this->rawQuery($schoolId)
            : AcademicSession::query();
    }

    protected function rawQuery(int $schoolId)
    {
        return AcademicSession::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId);
    }

    protected function resolveSchoolId(int|string|null $schoolId): ?int
    {
        $schoolId = $schoolId ?? Auth::user()?->school_id;

        return $schoolId !== null ? (int) $schoolId : null;
    }
}

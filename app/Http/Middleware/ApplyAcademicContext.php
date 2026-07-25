<?php

namespace App\Http\Middleware;

use App\Models\AcademicSession;
use App\Support\AcademicContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ApplyAcademicContext — "the faucet" for the dormant AcademicContext layer.
 *
 * Reads the user's pinned academic session from THEIR OWN web session and
 * sets it as the request-scoped AcademicContext override. Every context-aware
 * call site (Student::currentSession(), AcademicYearService, the exam/PTM/OSM
 * "working session" pattern, …) then resolves to the pinned session instead
 * of the school-wide `is_current` one.
 *
 * Safety properties (relied upon by the production rollout plan):
 *  - Feature-flagged: `features.academic_context` off ⇒ hard no-op.
 *  - No pin set ⇒ context stays null ⇒ behavior is byte-identical to before.
 *  - The pin is per-user and request-scoped; the global `is_current` flag is
 *    never touched. Queue jobs / commands never run this middleware, so they
 *    can never inherit a browser pin.
 *  - A stale/foreign/deleted pin is silently forgotten, never an error.
 *  - Pinning the current session is treated as "not pinned" (auto-unpin), so
 *    users aren't left "pinned to current" after a year rollover.
 *  - Closed (locked/archived) pinned sessions block non-read requests, except
 *    the switch route itself so the user can always unpin.
 */
class ApplyAcademicContext
{
    /** Web-session key holding the per-user pinned academic session id. */
    public const SESSION_KEY = 'academic_context.session_id';

    public function handle(Request $request, Closure $next): Response
    {
        // Defensive reset FIRST — protects long-lived workers (Octane etc.)
        // from a context leaking across requests, and guarantees the default
        // (null) state for every code path below that returns early.
        AcademicContext::reset();

        if (! config('features.academic_context')) {
            return $next($request);
        }

        $user = $request->user();
        if (! $user || ! $user->school_id) {
            return $next($request);
        }

        $pinnedId = (int) $request->session()->get(self::SESSION_KEY, 0);
        if ($pinnedId <= 0) {
            return $next($request);
        }

        // Re-validate the pin on every request: it must be a live (not
        // soft-deleted) session of the user's own school. Global scopes are
        // bypassed on purpose — the school check here must be explicit.
        $pinned = AcademicSession::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('school_id', $user->school_id)
            ->find($pinnedId);

        if (! $pinned) {
            $request->session()->forget(self::SESSION_KEY);

            return $next($request);
        }

        // Pinned to the session that IS current ⇒ same as not pinned.
        // (Also self-heals after a rollover made the pinned session current.)
        $currentId = AcademicSession::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('school_id', $user->school_id)
            ->where('is_current', true)
            ->value('id');

        if ($currentId !== null && (int) $currentId === $pinned->id) {
            $request->session()->forget(self::SESSION_KEY);

            return $next($request);
        }

        // Write-safety: a closed (locked/archived) session is read-only.
        // The switch route stays reachable so the user can always unpin.
        $isRead   = in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true);
        $isSwitch = $request->routeIs('school.academic-context.switch');

        if ($pinned->isClosed() && ! $isRead && ! $isSwitch) {
            $label = $pinned->displayShortLabel();

            if ($request->expectsJson()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Session {$label} is " . ($pinned->is_locked ? 'locked' : 'archived')
                        . ' and read-only. Switch back to the current session to make changes.',
                ], 409);
            }

            return redirect()->back()->with('error',
                "Session {$label} is " . ($pinned->is_locked ? 'locked' : 'archived')
                . ' and read-only. Switch back to the current session to make changes.');
        }

        AcademicContext::setSession($pinned->id);
        view()->share('academicContextPinned', $pinned);

        return $next($request);
    }
}

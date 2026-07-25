<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ApplyAcademicContext;
use App\Models\AcademicSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Pin / unpin the per-user academic session context.
 *
 * The pin lives in the user's own web session (see ApplyAcademicContext);
 * it never touches the school-wide `is_current` flag, so two users of the
 * same school can work in different sessions simultaneously.
 */
class AcademicContextController extends Controller
{
    public function switch(Request $request)
    {
        abort_unless(config('features.academic_context'), 404);

        $request->validate([
            'session_id' => 'nullable|integer',
        ]);

        $sessionId = (int) $request->input('session_id', 0);

        // Empty selection ⇒ back to the live current session.
        if ($sessionId <= 0) {
            $request->session()->forget(ApplyAcademicContext::SESSION_KEY);

            return redirect()->back()->with('success', 'Returned to the current session.');
        }

        // Explicit school-ownership check (global scopes bypassed on purpose).
        $session = AcademicSession::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->where('school_id', Auth::user()->school_id)
            ->find($sessionId);

        if (! $session) {
            return redirect()->back()->with('error', 'That academic session was not found.');
        }

        // Picking the current session = unpin (live mode).
        if ($session->is_current) {
            $request->session()->forget(ApplyAcademicContext::SESSION_KEY);

            return redirect()->back()->with('success', 'Returned to the current session.');
        }

        $request->session()->put(ApplyAcademicContext::SESSION_KEY, $session->id);

        $note = $session->isClosed() ? ' This session is read-only.' : '';

        return redirect()->back()->with('success',
            'Now viewing session ' . $session->name . '.' . $note);
    }
}

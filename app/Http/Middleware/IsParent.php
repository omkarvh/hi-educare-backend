<?php

namespace App\Http\Middleware;

use App\Traits\HandlesStudentSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class IsParent
{
    use HandlesStudentSession;

    public function handle(Request $request, Closure $next)
    {
        // Check for the active student session key
        if (!Session::has('active_student_id')) {
            // If the user is authenticated, try to re-initialize the student session
            // (e.g. session data was lost but auth cookie survived).
            $user = Auth::user();

            if ($user && $this->initializeStudentSession($user)) {
                // Session restored successfully — continue to the page
                return $next($request);
            }

            // Either not logged in, or no active student records found.
            // Log out to prevent a redirect loop (guest middleware on /login
            // would otherwise bounce an authenticated user back to /dashboard).
            if ($user) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect()->route('login')
                ->with('error', 'Please log in to access the parent portal.');
        }

        return $next($request);
    }
}
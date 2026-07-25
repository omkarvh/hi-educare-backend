<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureUserIsStaff
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        // Define all types that are allowed to access the staff app
        $staffTypes = ['school_admin', 'teacher', 'accountant', 'receptionist', 'librarian'];

        // ✅ THE FIX: Check the user->user_type column directly
        if ($user && in_array($user->user_type, $staffTypes)) {
            // If the user's type is in the list, let them proceed.
            return $next($request);
        }

        // Otherwise, block them with a "Forbidden" error.
        return response()->json(['message' => 'You do not have permission to access this resource.'], 403);
    }
}
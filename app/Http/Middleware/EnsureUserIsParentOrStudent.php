<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureUserIsParentOrStudent
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        $parentStudentTypes = ['parent', 'student'];

        // ✅ THE FIX: Check the user->user_type column directly
        if ($user && in_array($user->user_type, $parentStudentTypes)) {
            // If the user's type is 'parent' or 'student', let them proceed.
            return $next($request);
        }

        // Otherwise, block them.
        return response()->json(['message' => 'You do not have permission to access this resource.'], 403);
    }
}
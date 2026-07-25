<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RootAdminOnly
{
    /**
     * Handle an incoming request.
     * 
     * This middleware ensures that only the "Global/Root" Superadmin 
     * can access platform-wide settings, billing, and server diagnostics.
     * Restricted/Scoped admins are blocked from these actions.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if ($user && $user->user_type === 'superadmin' && !$user->is_restricted_admin) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Unauthorized. This action requires Root permissions.'], 403);
        }

        return redirect()->route('superadmin.dashboard')
            ->with('error', 'Access Denied: This area is reserved for the Root Superadmin only.');
    }
}

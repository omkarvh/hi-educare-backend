<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class CheckMaintenanceMode
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // If no user or superadmin, bypass
        if (!$user || $user->user_type === 'superadmin') {
            return $next($request);
        }

        $school = $user->school;

        // If no school or maintenance mode is OFF, bypass
        if (!$school || !$school->maintenance_mode) {
            return $next($request);
        }

        // Allow access to STAFF and ADMIN to fix settings/data
        if ($user->user_type === 'staff' || $user->user_type === 'school_admin') {
            return $next($request);
        }

        // Intercept PARENT and STUDENT
        if ($request->expectsJson()) {
            return response()->json([
                'error' => 'Maintenance Mode',
                'message' => 'Our portal is currently undergoing maintenance. Please try again later.',
                'school_name' => $school->name
            ], 503);
        }

        return response()->view('errors.maintenance', [
            'school' => $school
        ], 503);
    }
}

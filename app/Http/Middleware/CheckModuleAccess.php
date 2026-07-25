<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckModuleAccess
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  $module
     */
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user();

        // Superadmins bypass all module checks
        if (!$user || $user->user_type === 'superadmin') {
            return $next($request);
        }

        $school = $user->school;

        // For parent/student users, resolve school from active student session
        if (!$school && in_array($user->user_type, ['parent', 'student'])) {
            $activeStudentId = session('active_student_id');
            if ($activeStudentId) {
                $school = \App\Models\Student::find($activeStudentId)?->school;
            }
        }

        if (!$school) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'No school context found.'], 403);
            }
            abort(403, 'No school context found.');
        }

        $modulesConfig = config('modules', []);

        // If module exists in config and is core, allow access
        if (isset($modulesConfig[$module]) && ($modulesConfig[$module]['is_core'] ?? false)) {
            return $next($request);
        }

        // Check Plan Permissions
        $planFeatures = is_array($school->plan?->features) ? $school->plan->features : [];
        if (!in_array($module, $planFeatures)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'This feature is not included in your current subscription plan.'], 403);
            }
            return redirect()->route('school.dashboard')->with('error', 'This feature is not included in your current subscription plan. Please contact your administrator.');
        }

        // Check School Preferences & SuperAdmin Restrictions
        $disabledModules = is_array($school->disabled_modules) ? $school->disabled_modules : [];
        $restrictedModules = is_array($school->restricted_modules) ? $school->restricted_modules : [];

        if (in_array($module, $restrictedModules)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'This module has been restricted by the system administrator.'], 403);
            }
            return redirect()->route('school.dashboard')->with('error', 'This module has been restricted by the system administrator.');
        }

        if (in_array($module, $disabledModules)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'This module has been disabled by your school administrator.'], 403);
            }
            return redirect()->route('school.dashboard')->with('error', 'This module has been disabled by your school administrator.');
        }

        return $next($request);
    }
}

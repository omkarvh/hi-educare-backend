<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Apps\Core\Models\AppsTool;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CheckAppsToolAccess — Gate access to individual Apps Center tools.
 *
 * Usage: ->middleware('apps_tool:question_paper_generator')
 *
 * Checks:
 * 1. The tool exists and is active/beta in the registry
 * 2. The user's role is in the tool's roles_json
 */
class CheckAppsToolAccess
{
    public function handle(Request $request, Closure $next, string $toolKey): Response
    {
        $user = $request->user();

        if (!$user) {
            abort(403, 'Unauthorized.');
        }

        // Superadmins bypass tool access checks
        if ($user->user_type === 'superadmin') {
            return $next($request);
        }

        $tool = AppsTool::where('key', $toolKey)->first();

        if (!$tool) {
            abort(404, 'Tool not found.');
        }

        if (!in_array($tool->status, ['active', 'beta'], true)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'This tool is not currently available.'], 403);
            }
            return redirect()->route('school.apps.index')
                ->with('error', 'This tool is not currently available.');
        }

        // Check role access
        $userRoles = $user->getRoleNames()->toArray();
        $toolRoles = $tool->roles_json ?? [];

        // Also check user_type for backward compat (school_admin, etc.)
        $hasAccess = !empty(array_intersect($userRoles, $toolRoles))
            || in_array($user->user_type, $toolRoles, true);

        if (!$hasAccess) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'You do not have permission to access this tool.'], 403);
            }
            abort(403, 'You do not have permission to access this tool.');
        }

        // Share the tool instance with the request for downstream use
        $request->attributes->set('apps_tool', $tool);

        return $next($request);
    }
}

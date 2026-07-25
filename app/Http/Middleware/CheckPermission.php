<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     * This middleware checks if the user holds the permission(s) required for a route.
     *
     * Accepts a single permission ('hr.staff.view'), or multiple as an OR-set —
     * either pipe-delimited ('a|b') or as separate args ('a,b'). Access is granted
     * when the user has ANY of the listed permissions.
     *
     * @param  string  ...$permissions  One or more permission names.
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $needed = collect($permissions)
            ->flatMap(fn ($p) => explode('|', $p))
            ->map(fn ($p) => trim($p))
            ->filter()
            ->all();

        if (! $request->user() || empty($needed) || ! $request->user()->canAny($needed)) {
            abort(403, 'UNAUTHORIZED ACTION.');
        }

        return $next($request);
    }
}
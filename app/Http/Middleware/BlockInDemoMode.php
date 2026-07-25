<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hard-blocks security-sensitive endpoints while the platform runs in demo
 * mode (DEMO_MODE=true shows one-click login buttons — including superadmin —
 * so EVERY visitor must be assumed to hold root admin).
 *
 * Two modes:
 *   demo_block        — blocks EVERY request (use on routes where even GET
 *                        leaks data, e.g. backup downloads, or on whole
 *                        feature groups like the software updater).
 *   demo_block:write  — "view yes, change no": GET/HEAD pass through so demo
 *                        visitors can browse the pages, while POST/PUT/PATCH/
 *                        DELETE are blocked. Use on settings surfaces.
 */
class BlockInDemoMode
{
    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        if (!config('app.demo_mode')) {
            return $next($request);
        }

        if ($mode === 'write' && in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        $message = 'This action is disabled in demo mode for security.';

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }

        return back()->with('error', $message);
    }
}

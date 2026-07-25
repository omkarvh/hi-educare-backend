<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SchoolCurrencyMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if a user is authenticated and is a school user
        if (Auth::check() && Auth::user()->school_id) {
            $school = Auth::user()->school;
            if ($school) {
                // Set the currency symbol and code globally for the duration of this request
                config([
                    'school.currency_symbol' => $school->currency_symbol,
                    'school.currency_code' => $school->currency_code,
                ]);
            }
        }
        return $next($request);
    }
}
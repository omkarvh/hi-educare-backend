<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsSchoolUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && auth()->user()->school_id) {
            return $next($request);
        }
        // Redirect anyone who doesn't belong to a school
        return redirect('/');
    }
}
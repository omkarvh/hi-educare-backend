<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Auth;

class TrackOnlineUsers
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            try {
                // Use a Sorted Set to track online users
                // Member: user_id, Score: current timestamp
                Redis::zadd('online_users', time(), Auth::id());

                // Optional: Cleanup old users (older than 10 minutes) every X requests
                if (rand(1, 100) === 1) {
                    Redis::zremrangebyscore('online_users', '-inf', time() - 600);
                }
            } catch (\Throwable $e) {
                // Fail silently if Redis is down
            }
        }

        return $next($request);
    }
}

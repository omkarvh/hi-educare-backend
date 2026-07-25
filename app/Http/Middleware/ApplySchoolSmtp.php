<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Auth;

class ApplySchoolSmtp
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. If IdentifySchoolByDomain already set the school and SMTP, skip
        if (Config::get('app.current_school')) {
            return $next($request);
        }

        // 2. Check if user is logged in and belongs to a school
        $user = Auth::user();
        if ($user && $user->school) {
            $school = $user->school;
            Config::set('app.current_school', $school);

            // 3. Apply SMTP if enabled
            if ($school->mail_enabled && is_array($school->mail_config)) {
                $config = $school->mail_config;
                Config::set('mail.mailers.smtp.host', $config['host']);
                Config::set('mail.mailers.smtp.port', $config['port'] ?? 587);
                Config::set('mail.mailers.smtp.encryption', $config['encryption'] ?? null);
                Config::set('mail.mailers.smtp.username', $config['username']);
                Config::set('mail.mailers.smtp.password', $config['password']);
                Config::set('mail.from.address', $config['from_address']);
                Config::set('mail.from.name', $config['from_name']);

                if ($config['allow_insecure'] ?? false) {
                    Config::set('mail.mailers.smtp.stream', [
                        'ssl' => [
                            'allow_self_signed' => true,
                            'verify_peer' => false,
                            'verify_peer_name' => false,
                        ],
                    ]);
                }
            }
        }

        return $next($request);
    }
}

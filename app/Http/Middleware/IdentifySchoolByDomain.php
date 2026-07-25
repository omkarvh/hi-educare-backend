<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Redirect;
use Symfony\Component\HttpFoundation\Response;

class IdentifySchoolByDomain
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */

    /**
     * Pristine SMTP/from config, snapshotted once per worker (before any tenant
     * override is ever applied) so it can be restored on every request. Required
     * under Octane: the app (and Config repository) stays alive across many
     * requests per worker, so without an explicit reset a request that doesn't
     * match a custom domain would silently inherit the previous request's
     * tenant config (wrong school, wrong SMTP creds sending mail for a
     * different school).
     */
    private static ?array $defaultSmtpConfig = null;
    private static ?array $defaultMailFrom = null;

    /**
     * The complete set of hostnames that serve the central SaaS panel.
     * Built once per worker from config and cached in a static property.
     * This set is used to short-circuit domain detection so that platform
     * subdomains and server aliases are NEVER treated as school custom domains,
     * even if one was accidentally stored in the database.
     */
    private static ?array $centralDomains = null;

    public function handle(Request $request, Closure $next): Response
    {
        $this->resetTenantConfig();

        $host = $request->getHost();

        // --- LAYER 1: Central-panel hostname guard ---
        // Build the authoritative set of platform hostnames on first call.
        // This covers: the APP_URL host + any aliases in APP_CENTRAL_DOMAINS.
        // All of these must ALWAYS bypass school-website detection.
        if (self::$centralDomains === null) {
            $mainDomain = parse_url(config('app.url'), PHP_URL_HOST);
            $aliases    = (array) config('app.central_domains', []);

            self::$centralDomains = array_values(array_unique(
                array_filter(array_merge([$mainDomain], $aliases))
            ));
        }

        if (in_array($host, self::$centralDomains, true)) {
            // This is a central-panel request — never delegate to school website.
            return $next($request);
        }

        // --- LAYER 2: Custom-domain school lookup ---
        $school = School::where('custom_domain', $host)->first();

        // --- LAYER 3: DB-integrity guard ---
        // If a central-panel hostname was accidentally stored as a school's
        // custom_domain, refuse to honour it. The above in_array() already
        // catches the exact APP_URL host, but this extra check also prevents
        // a school from "claiming" a platform alias that was added to
        // APP_CENTRAL_DOMAINS AFTER their record was created.
        if ($school && in_array($school->custom_domain, self::$centralDomains, true)) {
            // Treat as central-panel access — do not activate school context.
            return $next($request);
        }

        if ($school && $school->domain_status !== 'active') {
            // Domain exists but is not active — block all access to the school website
            return response()->view('errors.domain-inactive', [
                'school' => $school,
                'status' => $school->domain_status,
            ], 403);
        }

        if ($school) {
            // Set current school in global config for easy access.
            // is_school_domain marks that this request ARRIVED on the school's
            // custom domain — the only signal that may switch public pages
            // (landing, notices, events, gallery) to the school website.
            // app.current_school alone is NOT enough: ApplySchoolSmtp also sets
            // it for any logged-in school user, including on the central domain.
            Config::set('app.current_school', $school);
            Config::set('app.is_school_domain', true);

            // 1. SaaS Restriction: If trying to access landing page root
            if ($request->is('/')) {
                // NEW section-builder site takes precedence. When it is live
                // (enabled builder config + published home page) let the request
                // proceed so HomeController can render it. Enabling the builder
                // disables the legacy landingConfig, so the legacy check below
                // would otherwise wrongly redirect a live builder site to login.
                if (school_website_uses_builder($school)) {
                    return $next($request);
                }
                // Check if school has an enabled legacy landing page
                $landingConfig = $school->landingConfig;
                if ($landingConfig && $landingConfig->is_enabled && $landingConfig->landing_page_template_id) {
                    // Let the request proceed to SchoolWebsiteController
                    return $next($request);
                }
                return Redirect::route('login');
            }

            // Allow public school website sub-pages
            if ($request->is('notices') || $request->is('events') || $request->is('gallery') || $request->is('gallery/*')) {
                // Builder-served sub-pages (dispatched by SchoolWebsiteDispatchController).
                if (school_website_uses_builder($school)) {
                    return $next($request);
                }
                $landingConfig = $school->landingConfig;
                if ($landingConfig && $landingConfig->is_enabled) {
                    return $next($request);
                }
                return Redirect::route('login');
            }

            // 2. SMTP Reconfiguration: If custom SMTP is enabled, apply it at runtime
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
                            'verify_peer'       => false,
                            'verify_peer_name'  => false,
                        ],
                    ]);
                }
            }
        }

        return $next($request);
    }

    private function resetTenantConfig(): void
    {
        if (self::$defaultSmtpConfig === null) {
            self::$defaultSmtpConfig = config('mail.mailers.smtp');
            self::$defaultMailFrom   = config('mail.from');
        }

        Config::set('app.current_school', null);
        Config::set('app.is_school_domain', false);
        Config::set('mail.mailers.smtp', self::$defaultSmtpConfig);
        Config::set('mail.from', self::$defaultMailFrom);
    }
}

<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        then: function () {
            // Super Admin Routes
            Route::middleware(['web', 'auth', 'superadmin'])
                ->prefix('superadmin')
                ->name('superadmin.')
                ->group(base_path('routes/superadmin.php'));

            // School User Routes
            Route::middleware(['web', 'school'])
                ->prefix('school')
                ->name('school.')
                ->group(base_path('routes/school.php'));

            // Apps Center Routes (inside school middleware)
            Route::middleware(['web', 'school'])
                ->prefix('school/apps')
                ->name('school.apps.')
                ->group(base_path('routes/apps.php'));

            // Parent & Student Routes
            Route::middleware(['web', 'maintenance'])
                ->group(base_path('routes/parent.php'));

            // This applies the 'api' middleware group to all your API routes
            // NOTE: Your routes are in `api_v1.php`, not `api.php`.
            Route::middleware(['api', 'maintenance'])
                ->prefix('api/v1')
                ->name('api.v1.')
                ->group(base_path('routes/api_v1.php'));

            // ZKTeco/eSSL iclock (ADMS) push protocol — HOST ROOT, no `web`
            // group (so no CSRF/session; device firmware can't carry a token).
            // Auth is by device serial inside the controller.
            Route::group([], base_path('routes/iclock.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware) {

        // Trust the fronting proxy / CDN (Cloudflare, Hostinger LiteSpeed, any
        // load balancer that terminates TLS). Without this, Laravel ignores the
        // X-Forwarded-Proto header and sees SSL-terminated requests as plain
        // http — which breaks SIGNED URLs: links are minted as https (via
        // URL::forceScheme('https') in AppServiceProvider) but validated against
        // http, so hash_hmac never matches and every /media/private/* signed
        // link 403s. nginx+php-fpm sets HTTPS=on directly and hides this; shared
        // hosting behind a proxy does not, so the header must be trusted.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_AWS_ELB
        );

        // Exempt update endpoints from maintenance mode.
        // Required because the deploy pipeline calls `artisan down` to protect
        // end users during file overwrites, but the admin's own AJAX calls to
        // complete the deploy (extract, migrate, cache, finalize, rollback)
        // must still be reachable. Without this, the deploy blocks itself.
        $middleware->preventRequestsDuringMaintenance(except: [
            'superadmin/server-status/update/*',
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\IdentifySchoolByDomain::class,
            \App\Http\Middleware\ApplySchoolSmtp::class,
            \App\Http\Middleware\TrackOnlineUsers::class,
        ]);

        // NOTE: defining the 'api' group replaces Laravel's default one, which ships
        // with `throttle:api`. Omitting it here left EVERY /api/v1 route — including
        // /login, /otp-login/request and /face/login — with no rate limiting at all.
        // The 'api' limiter is registered in AppServiceProvider::configureRateLimiting().
        $middleware->group('api', [
            'throttle:api',
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ]);

        // Your existing aliases
        $middleware->alias([
            'superadmin'   => \App\Http\Middleware\IsSuperAdmin::class,
            'school_user'  => \App\Http\Middleware\IsSchoolUser::class,
            'subscription' => \App\Http\Middleware\CheckSubscriptionStatus::class,
            'parent_auth'  => \App\Http\Middleware\IsParent::class,
            'permission'   => \App\Http\Middleware\CheckPermission::class,

            // ✅ ADD YOUR NEW MIDDLEWARE ALIASES HERE
            'role.staff'   => \App\Http\Middleware\EnsureUserIsStaff::class,
            'role.parent'  => \App\Http\Middleware\EnsureUserIsParentOrStudent::class,
            'module'       => \App\Http\Middleware\CheckModuleAccess::class,
            'maintenance'  => \App\Http\Middleware\CheckMaintenanceMode::class,
            'verified'     => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
            'root_admin'   => \App\Http\Middleware\RootAdminOnly::class,
            'demo_block'   => \App\Http\Middleware\BlockInDemoMode::class,
            'apps_tool'    => \App\Http\Middleware\CheckAppsToolAccess::class,

            // Driver app. MUST be paired with auth:sanctum — on its own that
            // only proves *a* valid token was presented, not that it belongs to
            // a driver rather than a parent or a teacher.
            'role.driver'  => \App\Http\Middleware\EnsureDriverToken::class,
        ]);

        // Your existing 'school' group
        $middleware->group('school', [
            \Illuminate\Auth\Middleware\Authenticate::class,
            'verified', // Added for enforcement via alias
            \App\Http\Middleware\IsSchoolUser::class,
            \App\Http\Middleware\CheckSubscriptionStatus::class,
            \App\Http\Middleware\SchoolCurrencyMiddleware::class,
            // Academic session context "faucet" — feature-flagged
            // (features.academic_context, default OFF); with no per-user pin
            // set it resets the context and passes through untouched.
            \App\Http\Middleware\ApplyAcademicContext::class,
        ]);
    })
    ->withSchedule(function ($schedule) {
        // NOTE: All scheduling has been moved to routes/console.php for better
        // compatibility with web-initiated scheduler runs on Windows/WAMP.
    })
    ->withExceptions(function (Exceptions $exceptions) {

        // DIAGNOSTIC (debug builds only): explain WHY a signed link was rejected.
        // "403 Invalid signature" has three very different causes and the stock
        // page names none of them. This logs the one fact that separates them:
        // whether the PATH+QUERY still hashes correctly (relative signature).
        //
        //   valid_relative = true  -> query is intact; the SCHEME or HOST Laravel
        //                             saw differs from the one it minted with
        //                             (proxy / APP_URL / forceScheme problem).
        //   valid_relative = false + expires already past -> the link simply aged
        //                             out (links are baked into the page HTML and
        //                             live media.private_ttl minutes, default 30).
        //   valid_relative = false + expires still future -> the QUERY STRING was
        //                             altered in transit (CDN/image optimiser/
        //                             cache stripping or rewriting it).
        //
        // Registered as renderable, not reportable: InvalidSignatureException
        // extends HttpException, which Laravel's internal don't-report list
        // swallows, so a reportable callback would never fire. Returning null
        // keeps the normal 403 page.
        $exceptions->renderable(function (\Illuminate\Routing\Exceptions\InvalidSignatureException $e, $request) {
            if (! config('app.debug')) {
                return null;
            }

            $expires = $request->query('expires');

            \Illuminate\Support\Facades\Log::warning('Signed URL rejected', [
                'full_url'         => $request->fullUrl(),
                'scheme'           => $request->getScheme(),
                'host'             => $request->getHost(),
                'query_keys'       => array_keys($request->query()),
                'has_signature'    => $request->query('signature') !== null,
                'expires'          => $expires,
                'expired'          => $expires !== null && (int) $expires < time(),
                'valid_relative'   => \Illuminate\Support\Facades\URL::hasValidRelativeSignature($request),
                'app_url'          => config('app.url'),
                'x_forwarded_proto' => $request->header('X-Forwarded-Proto'),
                'x_forwarded_host'  => $request->header('X-Forwarded-Host'),
                'server_https'     => $_SERVER['HTTPS'] ?? null,
                'sec_fetch_dest'   => $request->header('Sec-Fetch-Dest'),
                'user_agent'       => $request->userAgent(),
            ]);

            return null;
        });

        // SMTP transport failures ("Connection could not be established with
        // host ...") are an INFRASTRUCTURE condition, not an application bug.
        // Reported normally they write a ~40-frame stack trace per recipient,
        // which is what buried the log: one bulk attendance save = one trace per
        // parent. Trip the circuit breaker (so the next sends are skipped
        // entirely) and swallow the default report — MailHealth has already
        // logged one concise warning naming the host.
        $exceptions->reportable(function (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $e) {
            \App\Support\MailHealth::markDown($e->getMessage());

            return false;
        });

        // A failed email must never turn into a 500 for the user who was doing
        // something else entirely (marking attendance, recording a payment).
        $exceptions->renderable(function (\Symfony\Component\Mailer\Exception\TransportExceptionInterface $e, $request) {
            $message = 'Saved, but the notification email could not be sent — the mail server is unreachable. Check Settings → Mail.';

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['status' => 'error', 'message' => $message], 502);
            }

            return redirect()->back()->with('error', $message);
        });

        // No current academic session configured for the school. One friendly
        // handler instead of raw 500s from the many current-session lookups.
        $exceptions->renderable(function (\App\Services\Academic\NoCurrentSessionException $e, $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ], 409);
            }

            return redirect()->back()->with('error', $e->getMessage());
        });

        // Handle CSRF token mismatch (419) — redirect to login with a helpful message
        $exceptions->renderable(function (\Illuminate\Session\TokenMismatchException $e, $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Your session has expired. Please refresh and try again.',
                ], 419);
            }

            return redirect()->route('login')
                ->with('error', 'Your session expired. Please log in again.');
        });

        // Handle unauthenticated access — customize redirect for web vs API
        $exceptions->renderable(function (\Illuminate\Auth\AuthenticationException $e, $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthenticated. Please log in.',
                ], 401);
            }

            // Determine the correct login route based on the guard
            $guards = $e->guards();
            if (in_array('parent', $guards)) {
                return redirect()->guest(route('login'));
            }

            return redirect()->guest(route('login'))
                ->with('error', 'Please log in to continue.');
        });

        // Handle 404 (Not Found) - return JSON for API/AJAX, or themed page for web
        $exceptions->renderable(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'The requested resource or endpoint was not found.'
                ], 404);
            }
        });

        // Handle Model Not Found (e.g., BiometricDevice::findOrFail)
        $exceptions->renderable(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e, $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'The requested record could not be found in our database.'
                ], 404);
            }
        });

        // Handle Database Query Exceptions - prevent leaking SQL details in production
        $exceptions->renderable(function (\Illuminate\Database\QueryException $e, $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'A database error occurred. Please contact the system administrator.'
                ], 500);
            }
        });
    })
    ->withProviders([
        \App\Providers\AuthServiceProvider::class,
        \App\Providers\ParentPortalServiceProvider::class,
        \App\Providers\AdminLTEConfigServiceProvider::class,
    ])
    ->create();

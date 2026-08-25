<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use OwenIt\Auditing\Models\Audit;
use App\Observers\AuditObserver;
use Illuminate\Validation\Rules\Password;



class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            \App\Services\Onboarding\SchoolProvisioningServiceInterface::class,
            \App\Services\Onboarding\SchoolProvisioningService::class
        );

        // Academic session resolver — single source of truth for "current session".
        // Scoped: one instance (and memo) per request/job, never leaking across jobs.
        $this->app->scoped(\App\Services\Academic\AcademicYearService::class);

        // Per-school academic vocabulary (Class/Section/Subject) behind term().
        // Scoped for the same reason as AcademicYearService, and it matters more
        // here: term() memoizes the resolved words per request. As a singleton,
        // a queue worker processing a job for school A and then school B would
        // serve A's vocabulary to B — scoped gives each request/job its own memo.
        $this->app->scoped(\App\Services\TerminologyService::class);

        // PDF / screenshot engine. Default is the native-PHP CDP driver (no
        // Node.js on the server); PDF_DRIVER=browsershot rolls back to the old
        // node + Puppeteer path. See docs/pdf-engine-chrome-php-migration-plan.md.
        $this->app->bind(\App\Services\Pdf\PdfRenderer::class, function ($app) {
            return config('pdf.driver') === 'browsershot'
                ? new \App\Services\Pdf\BrowsershotDriver()
                : new \App\Services\Pdf\ChromeDriver();
        });

        // Intent Engine — zero-AI query engine singleton
        $this->app->singleton(\App\Services\IntentEngine\IntentEngineService::class, function ($app) {
            $engine = new \App\Services\IntentEngine\IntentEngineService(
                new \App\Services\IntentEngine\ParameterExtractor(),
                new \App\Services\IntentEngine\IntentClassifier(),
                new \App\Services\IntentEngine\IntentRegistry(),
                new \App\Services\IntentEngine\ResponseFormatter(),
            );
            $engine->getRegistry()->discover();

            return $engine;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Force HTTPS if APP_URL is https (common for production/SaaS behind proxies)
        if (str_starts_with(config('app.url'), 'https')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        $this->configureRateLimiting();

        $this->registerHealthChecks();

        // Apply panel-managed SMTP settings (Settings → Mail) over the .env
        // defaults, gated by the mail_override_enabled toggle.
        $this->applyPlatformMailSettings();

        // Fix for AdminLTE/Bootstrap Pagination
        \Illuminate\Pagination\Paginator::useBootstrap();

        $this->registerTerminologyDirectives();

        //
        Audit::observe(AuditObserver::class);
        \App\Models\StudentAttendance::observe(\App\Observers\StudentAttendanceObserver::class);
        \App\Models\FeeDeposit::observe(\App\Observers\FeeDepositObserver::class);
        \App\Models\Income::observe(\App\Observers\IncomeObserver::class);
        \App\Models\Expense::observe(\App\Observers\ExpenseObserver::class);

        // Register Broadcast Tracking Listener
        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Notifications\Events\NotificationSent::class,
            \App\Listeners\UpdateBroadcastLog::class
        );

        // Register Global Notification Delivery Logger
        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Notifications\Events\NotificationSent::class,
            \App\Listeners\LogNotificationDelivery::class
        );

        // SMTP circuit breaker: once a mail host has refused a connection, skip
        // further sends to it for a cooldown instead of re-dialling (and
        // re-logging a stack trace) once per recipient. Critical while
        // QUEUE_CONNECTION=sync, where every notification is delivered inline.
        \Illuminate\Support\Facades\Event::subscribe(
            \App\Listeners\SkipMailWhenTransportDown::class
        );

        // Register Login Telegram Alert Listener
        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Auth\Events\Login::class,
            \App\Listeners\SendLoginTelegramAlert::class
        );

        // Brute-force tripwire: failed-login bursts → superadmin Telegram.
        \Illuminate\Support\Facades\Event::listen(
            \Illuminate\Auth\Events\Failed::class,
            \App\Listeners\SendFailedLoginAlert::class
        );

        // Continuous Assessment: auto-generate the next sitting for recurring tests on publish.
        \Illuminate\Support\Facades\Event::listen(
            \App\Events\Assessment\OccurrencePublished::class,
            \App\Listeners\Assessment\GenerateNextOccurrence::class
        );

        // Continuous Assessment: notify parents/students that results are published (opt-in).
        \Illuminate\Support\Facades\Event::listen(
            \App\Events\Assessment\OccurrencePublished::class,
            \App\Listeners\Assessment\NotifyResultsPublished::class
        );

        // Min 8 chars, mixed case, numbers.
        //
        // symbols() and uncompromised() were deliberately dropped. uncompromised() makes a live
        // network call to the Have-I-Been-Pwned range API on every password submit: it sits on
        // the critical path of signup and password reset, and on a slow or blocked outbound
        // connection it fails the request for a reason the user cannot act on. symbols() on top
        // of that is a conversion killer on the signup form.
        //
        // Kept consistent across signup AND reset on purpose — a policy that lets you register
        // with a symbol-free password but refuses to let you reset to one is worse than either
        // rule alone.
        Password::defaults(function () {
            return app()->isProduction()
                ? Password::min(8)->mixedCase()->numbers()
                : Password::min(6);
        });

        // Share Navigation Data with Frontend Views
        // (memoized per-request: the composer fires for the layout AND the
        // _design-tokens partial — the queries must not run twice)
        $frontendNavData = null;
        \Illuminate\Support\Facades\View::composer(['welcome', 'layouts.app_public', 'layouts.guest', 'public.partials._design-tokens'], function ($view) use (&$frontendNavData) {
            $view->with('menuItems', $frontendNavData['menuItems'] ??= \App\Models\MenuItem::where('is_visible', true)->orderBy('order')->get());

            // rescue(): the public site must not 500 if the footer_columns
            // migration hasn't run yet on this install.
            $view->with('footerColumns', $frontendNavData['footerColumns'] ??= rescue(fn () => \App\Models\FooterColumn::orderBy('order')->get(), collect(), false));

            $keys = [
                'front_nav_style',
                'front_nav_bg_color',
                'front_nav_text_color',
                'front_nav_sticky',
                'front_nav_logo_type',
                'app_logo',
                'app_name',
                'front_footer_bg_color',
                'front_footer_text_color',
                'front_primary_color',
                'front_secondary_color',
                'front_footer_description',
                'front_footer_copyright',
                'front_footer_social_facebook',
                'front_footer_social_twitter',
                'front_footer_social_linkedin',
                'front_footer_social_instagram',
                'front_footer_social_youtube',
                'front_footer_social_github',
                'front_footer_social_whatsapp',
                'front_footer_company_name',
                'favicon',
                // SEO (read by the layout head + welcome's JSON-LD)
                'front_seo_title',
                'front_seo_title_suffix',
                'front_seo_description',
                'front_seo_keywords',
                'front_seo_image',
                'front_seo_rating',
                'front_seo_rating_count',
                // WhatsApp FAB partial
                'front_whatsapp_number',
                'front_whatsapp_message',
                'front_whatsapp_enabled',
                // Theming (Phase 4)
                'front_font_pair',
                'front_fx_progress',
                'front_fx_reveal',
            ];
            $view->with('navSettings', $frontendNavData['navSettings'] ??= \App\Models\Setting::whereIn('key', $keys)->pluck('value', 'key'));
        });

        // ── Global Floating Chatbot FAB ──
        \Illuminate\Support\Facades\View::composer('partials.chatbot-fab', function ($view) {
            try {
                $settings = \App\Models\Setting::whereIn('key', [
                    'ai_enabled',
                    'ai_fab_parent',
                    'ai_fab_school',
                    'ai_chatbot_name',
                    'ai_chatbot_icon',
                    'ai_chatbot_logo',
                    'ai_mode',
                ])->pluck('value', 'key');

                $aiEnabled  = ($settings['ai_enabled'] ?? '') === 'true' || ($settings['ai_enabled'] ?? '') === '1';

                // Check if any AI models are enabled or if using local Ollama
                $aiMode = $settings['ai_mode'] ?? 'gemini';
                $hasEnabledModels = in_array($aiMode, ['local', 'ollama', 'intent'], true) || \App\Models\KnowledgeBase\AiModel::where('is_enabled', true)->exists();

                $isParent = request()->is('parent*') || request()->routeIs('parent.*');
                $isSchool = request()->is('school*') || request()->routeIs('school.*');

                $fabEnabled = false;
                $isChatbotPage = false;
                $fabUrl = '#';

                if ($isParent) {
                    $fabEnabled = ($settings['ai_fab_parent'] ?? 'true') === 'true' || ($settings['ai_fab_parent'] ?? '1') === '1';
                    $isChatbotPage = request()->routeIs('parent.chatbot.*');
                    if (\Illuminate\Support\Facades\Route::has('parent.chatbot.index')) {
                        $fabUrl = route('parent.chatbot.index', ['widget' => 1]);
                    }
                } elseif ($isSchool) {
                    $fabEnabled = ($settings['ai_fab_school'] ?? 'true') === 'true' || ($settings['ai_fab_school'] ?? '1') === '1';
                    $isChatbotPage = request()->routeIs('school.knowledge-base.chatbot.*');
                    if (\Illuminate\Support\Facades\Route::has('school.knowledge-base.chatbot.index')) {
                        $fabUrl = route('school.knowledge-base.chatbot.index', ['widget' => 1]);
                    }
                }

                $shouldShow = $aiEnabled && $fabEnabled && $hasEnabledModels && !$isChatbotPage && ($isParent || $isSchool);

                $view->with('__chatbot_fab_show', $shouldShow);
                $view->with('__chatbot_fab_name', $settings['ai_chatbot_name'] ?? 'AI Assistant');
                $view->with('__chatbot_fab_icon', $settings['ai_chatbot_icon'] ?? 'fas fa-robot');
                $view->with('__chatbot_fab_logo', $settings['ai_chatbot_logo'] ?? '');
                $view->with('__chatbot_fab_url', $fabUrl);
            } catch (\Exception $e) {
                $view->with('__chatbot_fab_show', false);
            }
        });
    }

    /**
     * @term / @terms — the Blade sugar for the per-school academic vocabulary.
     *
     *   @term('class')   -> Class   / Year   / Grade
     *   @terms('class')  -> Classes / Years  / Grades
     *
     * Both escape their output like {{ }} does, because these words are
     * school-supplied. NOTE for the Blade sweep: inside a <script> block that
     * escaping turns an apostrophe into &#039;, so JS string contexts want
     * {{ term('class') }} in a data attribute or @json(), not a bare @term.
     * That is the 149-occurrence script zone called out in the plan (§1b).
     */
    private function registerTerminologyDirectives(): void
    {
        \Illuminate\Support\Facades\Blade::directive('term', function ($expression) {
            return "<?php echo e(term($expression)); ?>";
        });

        \Illuminate\Support\Facades\Blade::directive('terms', function ($expression) {
            return "<?php echo e(terms($expression)); ?>";
        });
    }

    /**
     * Register the named rate limiters used by the `throttle:` middleware.
     *
     * These did not exist. bootstrap/app.php replaces the `api` middleware group
     * wholesale, which dropped Laravel's default `throttle:api`, and routes/api_v1.php
     * declares no throttles of its own — so every API endpoint, including /login,
     * /otp-login/request and /face/login, accepted unlimited requests.
     */
    private function configureRateLimiting(): void
    {
        // General API ceiling. Mirrors Laravel's stock `api` limiter, which the
        // custom `api` middleware group had removed. Per-user once authenticated,
        // per-IP before that.
        \Illuminate\Support\Facades\RateLimiter::for('api', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(60)
                ->by($request->user()?->id ?: $request->ip());
        });

        // Credential-guessing surface: /api/v1/login, /api/v1/driver/login, /face/login,
        // and the OTP verify endpoints. Keyed on identifier + IP so one attacker cannot
        // lock out an entire NAT'd school by hammering a single account, and one IP
        // cannot quietly spray many accounts.
        \Illuminate\Support\Facades\RateLimiter::for('auth-login', function (\Illuminate\Http\Request $request) {
            // Driver login posts `school_email` + `vehicle_number` (and, once the
            // driver-identity work lands, `login_code`) — none of which are
            // `username`/`email`. Without them the per-identifier bucket collapsed
            // to a bare IP key, so one attacker could spray every vehicle on a
            // school from one address inside the loose 20/min IP allowance.
            $identifier = \Illuminate\Support\Str::lower(trim(implode('|', array_filter([
                (string) $request->input('username', ''),
                (string) $request->input('email', ''),
                (string) $request->input('login_code', ''),
                (string) $request->input('school_email', ''),
                (string) $request->input('vehicle_number', ''),
            ]))));

            return [
                \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by($identifier . '|' . $request->ip()),
                \Illuminate\Cache\RateLimiting\Limit::perMinute(20)->by($request->ip()),
            ];
        });

        // Driver-app control endpoints (trip start/stop). These carry a bearer-style
        // `api_token` in the BODY rather than a header, so they sat outside every
        // limiter we had: an unauthenticated caller could hammer them for free.
        //
        // Keyed on the token (hashed — tokens must not land in cache keys in the
        // clear) with an IP backstop, because an attacker can randomise the token
        // field and would otherwise get a fresh bucket on every request.
        \Illuminate\Support\Facades\RateLimiter::for('driver-control', function (\Illuminate\Http\Request $request) {
            $token = sha1((string) $request->input('api_token', ''));

            return [
                \Illuminate\Cache\RateLimiting\Limit::perMinute(20)->by('drv-ctl:' . $token),
                \Illuminate\Cache\RateLimiting\Limit::perMinute(120)->by('drv-ctl-ip:' . $request->ip()),
            ];
        });

        // Driver-app GPS ingestion. Far higher ceiling than the control endpoints:
        // the app pings roughly every 10s while the bus is moving, and flushing a
        // queued offline burst sends several pings back-to-back.
        //
        // The per-IP backstop is deliberately generous (600/min ≈ 100 buses at one
        // ping per 10s). Drivers are on mobile data and carrier-grade NAT routinely
        // puts a whole fleet behind one public IP — a tight IP cap would silently
        // stop tracking real buses, which is a worse outcome than the abuse it
        // prevents.
        \Illuminate\Support\Facades\RateLimiter::for('driver-ping', function (\Illuminate\Http\Request $request) {
            $token = sha1((string) $request->input('api_token', ''));

            return [
                \Illuminate\Cache\RateLimiting\Limit::perMinute(120)->by('drv-ping:' . $token),
                \Illuminate\Cache\RateLimiting\Limit::perMinute(600)->by('drv-ping-ip:' . $request->ip()),
            ];
        });

        // The web login form specifically. Deliberately LOOSER than the limiter inside
        // LoginRequest (5/min per identifier+IP): that one trips first and answers with a
        // friendly "try again in N seconds" validation error on the login page, whereas
        // this middleware can only return a bare 429 error page. Keeping the middleware
        // above the FormRequest's threshold means humans get the good message and this
        // stays a genuine backstop — it still catches malformed posts that never reach
        // the FormRequest at all.
        \Illuminate\Support\Facades\RateLimiter::for('auth-login-web', function (\Illuminate\Http\Request $request) {
            $identifier = \Illuminate\Support\Str::lower((string) $request->input('email', ''));

            return [
                \Illuminate\Cache\RateLimiting\Limit::perMinute(10)->by($identifier . '|' . $request->ip()),
                \Illuminate\Cache\RateLimiting\Limit::perMinute(30)->by($request->ip()),
            ];
        });

        // OTP *send* endpoints. Each call dispatches a real SMS/WhatsApp message, so
        // an unthrottled endpoint is both an SMS bomb aimed at arbitrary phone numbers
        // and a direct bill against the school's messaging credits.
        //
        // OtpLoginService already caps verify attempts and enforces a 60s per-user
        // resend cooldown — but nothing capped how many DISTINCT identifiers one IP
        // could request OTPs for. That is the hole this closes.
        // Also covers password-reset-link requests, which send a real email.
        \Illuminate\Support\Facades\RateLimiter::for('auth-otp-send', function (\Illuminate\Http\Request $request) {
            $identifier = \Illuminate\Support\Str::lower(
                (string) ($request->input('identifier') ?? $request->input('phone') ?? $request->input('email') ?? '')
            );

            return [
                \Illuminate\Cache\RateLimiting\Limit::perMinute(3)->by($identifier . '|' . $request->ip()),
                \Illuminate\Cache\RateLimiting\Limit::perMinute(10)->by($request->ip()),
            ];
        });

        // Self-service school signup. Low ceiling: a human registers a school once.
        \Illuminate\Support\Facades\RateLimiter::for('auth-register', function (\Illuminate\Http\Request $request) {
            return \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by($request->ip());
        });
    }

    /**
     * Apply the platform Mail (SMTP) settings saved in the Settings panel.
     *
     * Historically these DB values were saved but NEVER applied — email
     * always used .env, and only the "Test Mail" button read them (making a
     * passing test misleading). They now take effect for real, but only when
     * the superadmin turns the mail_override_enabled toggle ON; OFF keeps
     * the .env behaviour. School-specific SMTP (ApplySchoolSmtp /
     * AppliesSchoolSmtp) still overrides this later per school.
     *
     * Note for queue workers: settings changes apply after queue:restart
     * (workers boot once); web requests pick them up within the cache TTL.
     */
    private function applyPlatformMailSettings(): void
    {
        try {
            $settings = \Illuminate\Support\Facades\Cache::remember(
                'platform_mail_settings',
                300,
                fn () => \App\Models\Setting::whereIn('key', [
                    'mail_override_enabled', 'mail_host', 'mail_port', 'mail_username',
                    'mail_password', 'mail_encryption', 'mail_from_address', 'mail_from_name',
                ])->pluck('value', 'key')->all()
            );

            if (($settings['mail_override_enabled'] ?? '0') !== '1' || empty($settings['mail_host'])) {
                return;
            }

            config([
                'mail.mailers.smtp.host'       => $settings['mail_host'],
                'mail.mailers.smtp.port'       => (int) ($settings['mail_port'] ?? 587),
                'mail.mailers.smtp.username'   => $settings['mail_username'] ?? null,
                'mail.mailers.smtp.password'   => $settings['mail_password'] ?? null,
                'mail.mailers.smtp.encryption' => $settings['mail_encryption'] ?: null,
            ]);

            if (!empty($settings['mail_from_address'])) {
                config(['mail.from.address' => $settings['mail_from_address']]);
            }
            if (!empty($settings['mail_from_name'])) {
                config(['mail.from.name' => $settings['mail_from_name']]);
            }
        } catch (\Throwable $e) {
            // Never block boot on this (e.g. settings table missing during
            // a fresh install or migration).
        }
    }

    /**
     * Register the scheduled self-tests shown in the System Health Center.
     * Results are stored via spatie/laravel-health and rendered on the
     * superadmin System Health page; `health:check` runs them on schedule.
     */
    private function registerHealthChecks(): void
    {
        if (!class_exists(\Spatie\Health\Facades\Health::class)) {
            return;
        }

        $checks = [
            \Spatie\Health\Checks\Checks\DatabaseCheck::new(),
            \Spatie\Health\Checks\Checks\CacheCheck::new(),
            // Custom, cross-platform disk check. Spatie's UsedDiskSpaceCheck
            // shells out to `df` (absent on Windows), which throws RegexFailed
            // on the empty output. See App\Checks\UsedDiskSpaceCheck.
            \App\Checks\UsedDiskSpaceCheck::new()
                ->warnWhenUsedSpaceIsAbovePercentage(80)
                ->failWhenUsedSpaceIsAbovePercentage(90),
            // Heartbeat is written by health:schedule-check-heartbeat (scheduled
            // every minute) — doubles as a "is cron actually running?" test.
            \Spatie\Health\Checks\Checks\ScheduleCheck::new()
                ->heartbeatMaxAgeInMinutes(10),
            new \App\Checks\PhpExtensionsCheck(),
            // Real browser render through the same pipeline receipts/marksheets/
            // ID cards use. Registered in every environment, not just production:
            // every caller falls back to DomPDF silently, so a broken engine is
            // invisible without this — and it is just as worth catching on a
            // staging box as on a live one.
            new \App\Checks\PdfEngineCheck(),
        ];

        // Only meaningful on live servers; on local dev these would always fail.
        if (app()->isProduction()) {
            $checks[] = \Spatie\Health\Checks\Checks\DebugModeCheck::new();
            $checks[] = \Spatie\Health\Checks\Checks\EnvironmentCheck::new();
        }

        \Spatie\Health\Facades\Health::checks($checks);
    }
}

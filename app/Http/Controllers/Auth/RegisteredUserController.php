<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Setting;
use Illuminate\Support\Str;
use App\Models\School;
use App\Models\User;
use App\Models\Subscription;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        // Dynamic Plan Fetching from SuperAdmin Settings
        $activePlanIds = \App\Models\Setting::where('key', 'registration_active_plans')->value('value');

        if ($activePlanIds) {
            $ids = json_decode($activePlanIds, true);
            $plans = Plan::whereIn('id', $ids)->get();
        } else {
            // Fallback: If no setting, show all plans (or filter by status if column existed)
            $plans = Plan::all();
        }

        // Fetch Currency Symbol
        $currencySymbol = \Illuminate\Support\Facades\Cache::remember('currency_symbol', 3600, fn() => \App\Models\Setting::where('key', 'currency_symbol')->value('value') ?? '$');

        if ($this->captchaEnabled()) {
            $this->freshCaptcha();
        }

        return view('auth.register', compact('plans', 'currencySymbol'));
    }

    /**
     * The validation rules for the whole registration form, keyed by the wizard step the
     * field lives on. Shared by store() and validateStep() so the client cannot advance
     * past a step that the final submit would then reject.
     *
     * @return array<string, array<string, mixed>>
     */
    private function rulesByStep(bool $captchaEnabled): array
    {
        return [
            1 => [
                'plan_id' => ['required', 'exists:plans,id'],
            ],
            2 => [
                'school_name' => ['required', 'string', 'max:255'],
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
                'phone' => ['required', 'string', 'max:20'],
            ],
            3 => array_filter([
                // Deliberately NOT symbols()->uncompromised(). Requiring symbols on a signup
                // form is a conversion killer, and uncompromised() makes a live network call to
                // the Have-I-Been-Pwned API on the critical path — it adds latency and, on a slow
                // or blocked outbound connection, fails the registration for a reason the user
                // cannot act on. The client shows a strength meter that advises instead.
                'password' => ['required', 'confirmed', Rules\Password::min(8)->mixedCase()->numbers()],
                'captcha_answer' => $captchaEnabled ? ['required', 'numeric', $this->captchaRule()] : null,
            ]),
        ];
    }

    private function captchaRule(): \Closure
    {
        return function ($attribute, $value, $fail) {
            if ($value != session('captcha_answer')) {
                $fail('The security question answer is incorrect.');
            }
        };
    }

    private function captchaEnabled(): bool
    {
        return \App\Models\Setting::where('key', 'reg_math_captcha_enabled')->value('value') != '0';
    }

    /**
     * Generate (and store) a fresh math captcha challenge.
     */
    private function freshCaptcha(): string
    {
        $a = rand(1, 9);
        $b = rand(1, 9);

        session(['captcha_challenge' => "{$a} + {$b}", 'captcha_answer' => $a + $b]);

        return "{$a} + {$b}";
    }

    /**
     * Validate a single wizard step without creating anything.
     * POST /register/validate-step
     *
     * Lets the client gate step 1→2 and 2→3 against the REAL server rules, so a user no
     * longer discovers at the final submit — after investing in all three steps — that
     * their email was already taken back on step 2.
     */
    public function validateStep(Request $request): \Illuminate\Http\JsonResponse
    {
        $step = (int) $request->input('step');
        $rules = $this->rulesByStep($this->captchaEnabled())[$step] ?? null;

        if (! $rules) {
            return response()->json(['message' => 'Unknown step.'], 422);
        }

        // Validating the captcha here would consume nothing, but a wrong answer on a step
        // probe should not be reported as if the user had submitted — only validate it on
        // the real submit.
        unset($rules['captcha_answer']);

        $request->validate($rules);

        return response()->json(['ok' => true]);
    }

    /**
     * Live availability check for a single field.
     * POST /register/check
     *
     * NOTE ON ENUMERATION: this reveals whether an email is already registered. That is a
     * deliberate, narrow trade — the final submit already reveals exactly the same thing via
     * the `unique:users` rule, so withholding it here would be security theatre while costing
     * every honest user a wasted round trip through all three steps. The endpoint is throttled
     * (see routes/auth.php) to keep it from becoming a bulk-harvesting oracle.
     */
    public function check(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'field' => ['required', 'string', 'in:email,school_name'],
            'value' => ['required', 'string', 'max:255'],
        ]);

        $value = trim($request->input('value'));

        if ($request->input('field') === 'email') {
            $taken = User::where('email', $value)->exists();

            return response()->json([
                'available' => ! $taken,
                'message' => $taken
                    ? 'This email is already registered. Try signing in instead.'
                    : 'Looks good.',
            ]);
        }

        // School names are not unique — the slug is. Resolve the slug the same way store()
        // does and show the user what they will actually get, rather than silently handing
        // them "apex-academy-3" after the fact.
        $slug = $this->uniqueSlug($value);

        return response()->json([
            'available' => true,
            'slug' => $slug,
            'message' => $slug === Str::slug($value)
                ? 'Available.'
                : 'That name is taken, so your address will be "' . $slug . '".',
        ]);
    }

    /**
     * Issue a new captcha challenge.
     * GET /register/captcha
     *
     * Only called by the client when the captcha itself was answered wrongly. Previously any
     * failed submit reloaded the page, which regenerated the challenge — so a user who merely
     * mistyped their email had to solve a brand new sum for their trouble.
     */
    public function captcha(): \Illuminate\Http\JsonResponse
    {
        return response()->json(['challenge' => $this->freshCaptcha()]);
    }

    /**
     * Resolve a school name to a slug that is not already taken.
     */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;

        while (School::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $regSettings = \App\Models\Setting::whereIn('key', [
            'reg_enable_email_verification',
            'reg_enable_phone_verification',
            'reg_math_captcha_enabled'
        ])->pluck('value', 'key');

        $captchaEnabled = ($regSettings['reg_math_captcha_enabled'] ?? '1') != '0';

        $rules = array_merge(...array_values($this->rulesByStep($captchaEnabled)));

        $request->validate($rules);

        try {
            $selectedPlan = Plan::findOrFail($request->plan_id);

            $user = DB::transaction(function () use ($request, $selectedPlan, $regSettings) {

                // Create the school with the selected plan.
                $isTrial = $selectedPlan->is_trial;

                $slug = $this->uniqueSlug($request->school_name);

                $school = School::create([
                    'name' => $request->school_name,
                    'slug' => $slug,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'plan_id' => $selectedPlan->id,
                    'status' => $isTrial ? 'active' : 'inactive',
                    'subscription_ends_at' => $isTrial ? now()->addDays($selectedPlan->trial_days ?: 14) : now(),
                    'dashboard_style' => Setting::where('key', 'default_dashboard_theme')->value('value') ?? 'classic',
                    'api_key' => Str::random(32),
                    'currency_symbol' => platform_currency_symbol(),
                    'currency_code' => platform_currency_code(),
                ]);

                // Create initial Subscription History entry
                Subscription::create([
                    'school_id' => $school->id,
                    'plan_id' => $selectedPlan->id,
                    'starts_at' => now(),
                    'ends_at' => $isTrial ? now()->addDays($selectedPlan->trial_days ?: 14) : now(),
                    'status' => $isTrial ? 'active' : 'inactive',
                    'notes' => $isTrial ? 'Trial started' : 'Pending initial payment',
                    'verification_method' => 'manual',
                ]);

                $user = User::create([
                    'name' => $request->name,
                    'email' => $request->email,
                    'password' => Hash::make($request->password),
                    'user_type' => 'school_admin',
                    'school_id' => $school->id,
                ]);

                $adminRole = Role::where('name', 'school_admin')->first();
                if ($adminRole) {
                    $user->assignRole($adminRole);
                }

                // Auto-provision fee receipt template and numbering config
                // so receipts work out-of-the-box without manual setup.
                app(\App\Services\FeeReceiptFallbackService::class)->resolveTemplate($school);

                return $user;
            });

            // Trigger Registration Notification
            try {
                $user->notify(new \App\Notifications\SuperAdmin\SchoolRegisteredNotification($user->school));
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::warning('Registration notification failed: ' . $e->getMessage());
            }

            // Calculate post-registration redirect
            $postRegRedirect = route('school.dashboard', [], false);
            if (!$selectedPlan->is_trial) {
                $postRegRedirect = route('school.subscription.select_gateway', [
                    'plan_id' => $selectedPlan->id,
                    'type' => 'monthly'
                ], false);
            }

            // Handle Email Verification if enabled
            $enableEmailVer = $regSettings['reg_enable_email_verification'] ?? '0';
            \Illuminate\Support\Facades\Log::info("Email Verification Check: Setting Value is '{$enableEmailVer}'");

            if ($enableEmailVer == '1') {
                try {
                    $user->sendEmailVerificationNotification();
                    \Illuminate\Support\Facades\Log::info("Sent verification email for {$user->email}");
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("Failed to send verification email for {$user->email}: " . $e->getMessage());
                    // We don't crash the registration, but we notify the session
                    session()->flash('warning', 'Registration successful, but the verification email could not be sent. Please check your email settings or try resending from the dashboard.');
                }
            } else {
                // If disabled, mark as verified to avoid blocking user later in middleware
                $user->forceFill(['email_verified_at' => now()])->save();
                \Illuminate\Support\Facades\Log::info("Auto-verified user {$user->email} because setting is '{$enableEmailVer}'");
            }

            // Handle Phone Verification if enabled
            if (($regSettings['reg_enable_phone_verification'] ?? '0') == '1') {
                // BUG FIX: Cast OTP to string to prevent type mismatch in comparison
                $otp = (string) random_int(100000, 999999);
                $user->forceFill([
                    'otp' => $otp,
                    'otp_expires_at' => now()->addMinutes(10),
                ])->save();

                // If both email + phone verification enabled, phone OTP acts as the
                // primary gate. Auto-verify email to prevent dual-verification deadlock.
                if ($enableEmailVer == '1' && is_null($user->email_verified_at)) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                    \Illuminate\Support\Facades\Log::info("Auto-verified email for {$user->email} because phone OTP is the primary verification gate.");
                }

                // Send OTP via WhatsApp/SMS with full context
                try {
                    $user->notify(new \App\Notifications\LoginOtpNotification(
                        $otp,
                        $user->school,
                        $request->phone // Direct phone from registration form
                    ));
                } catch (\Exception $e) {
                    \Illuminate\Support\Facades\Log::error("Registration OTP send failed for {$user->email}: " . $e->getMessage());
                }

                session([
                    'otp_user_id' => $user->id,
                    'post_otp_redirect' => $postRegRedirect,
                    'otp_is_registration' => true,
                    'otp_resend_cooldown' => now()->addSeconds(60),
                ]);

                $message = 'Account created! Please verify your phone number with the OTP sent.';

                if ($request->expectsJson()) {
                    return response()->json(['redirect' => route('otp.verify'), 'message' => $message]);
                }

                return redirect()->route('otp.verify')->with('success', $message);
            }

            event(new Registered($user));
            Auth::login($user);

            $message = $selectedPlan->is_trial
                ? 'Welcome! Your free trial has started.'
                : 'Account created! Please complete your payment to activate your plan.';

            if ($request->expectsJson()) {
                return response()->json(['redirect' => $postRegRedirect, 'message' => $message]);
            }

            return redirect($postRegRedirect)->with('success', $message);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Registration failed: ' . $e->getMessage());

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'An unexpected error occurred during registration.',
                ], 500);
            }

            return redirect()->back()->withInput()->with('error', 'An unexpected error occurred during registration.');
        }
    }
}

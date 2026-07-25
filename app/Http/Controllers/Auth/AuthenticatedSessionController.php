<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Validation\ValidationException; // <-- Add this

class AuthenticatedSessionController extends Controller
{
    use \App\Traits\HandlesStudentSession;
    /**
     * Display the login view.
     */
    public function create(): View
    {
        $school = config('app.current_school');

        // Whether to show the "Sign in with OTP" button.
        //
        // This is now its OWN setting, separate from `otp_enabled_for_schools`. Those two were
        // welded together, and they mean very different things:
        //
        //   otp_enabled_for_schools  → forces a SECOND factor: every school user must enter an
        //                              OTP *after* their password. Changes how everyone logs in.
        //   otp_passwordless_enabled → merely offers OTP as an ALTERNATIVE to the password.
        //                              Additive; nobody's existing login changes.
        //
        // Because one flag drove both, you could not offer passwordless login without also
        // imposing 2FA on every user — which is almost certainly why the passwordless feature was
        // never switched on by anyone.
        $otpLoginEnabled = \Illuminate\Support\Facades\Cache::remember('otp_passwordless_enabled', 60, function () {
            return \App\Models\Setting::where('key', 'otp_passwordless_enabled')->value('value') ?? '0';
        }) == '1';

        // Resolve the design: per-school style on school domains, otherwise the
        // superadmin-selected platform style for the central login page.
        $style = $school
            ? $school->login_style
            : \Illuminate\Support\Facades\Cache::remember('platform_login_style', 300, function () {
                return \App\Models\Setting::where('key', 'platform_login_style')->value('value') ?? 'default';
            });

        if ($style && $style !== 'default' && array_key_exists($style, config('login_styles', []))) {
            $variant = 'auth.login_variants.' . $style;
            if (view()->exists($variant)) {
                $viewData = compact('otpLoginEnabled');

                // For the custom design, load the saved configuration.
                if ($style === 'custom') {
                    $viewData['customConfig'] = $school
                        ? (is_array($school->custom_login_config) ? $school->custom_login_config : [])
                        : json_decode(
                            \Illuminate\Support\Facades\Cache::remember('custom_login_config', 300, function () {
                                return \App\Models\Setting::where('key', 'custom_login_config')->value('value') ?? '{}';
                            }),
                            true
                        );
                }

                return view($variant, $viewData);
            }
        }

        return view('auth.login', compact('otpLoginEnabled'));
    }

    /**
     * Handle an incoming authentication request.
     */
    /**
     * Handle an incoming authentication request.
     *
     * Answers with JSON when asked (the login page now submits over fetch), so a wrong
     * password no longer costs a full document reload — which used to re-fetch the web fonts,
     * re-seed the particle animation and wipe the form. Failures need no special handling
     * here: ValidationException and the throttle already render as 422/429 JSON for
     * expectsJson() requests, so only the success paths below have to branch.
     */
    public function store(LoginRequest $request): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        // Validate the credentials WITHOUT establishing a session. The previous
        // implementation called Auth::attempt() (a full login — firing the Login
        // event, writing the remember cookie) purely to test the password, then
        // immediately logged the user out again. Every authorization check below
        // now runs against a user we have merely identified, and Auth::login() is
        // called exactly once, at the point we have decided to let them in.
        //
        // Going through the LoginRequest also restores the two things the inline
        // attempt had silently disabled: rate limiting, and login by admission
        // number / staff ID card.
        $user = $request->authenticate();

        // Block staff whose employment has ended (suspended / resigned / terminated).
        // Users without a staff record — e.g. the main school admin — are unaffected.
        if ($user->isAccessRevoked()) {
            throw ValidationException::withMessages([
                'email' => 'Your account has been deactivated. Please contact administration.',
            ]);
        }

        // Bypass OTP for Super Admin or if the school has it disabled
        if ($user->user_type === 'superadmin') {
            // Log the user in properly now that all checks have passed.
            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();
            return $this->loginSucceeded($request, route('dashboard', absolute: false));
        }

        // Initialize Student Session for Parents/Students
        if (!$this->initializeStudentSession($user)) {
            throw ValidationException::withMessages([
                'email' => 'No active student records found for this account.',
            ]);
        }

        // --- TENANT PROTECTION ---
        // If accessed via custom domain, ensure user belongs to this school
        $currentSchool = config('app.current_school');
        if ($currentSchool && $user->school_id != $currentSchool->id) {
            throw ValidationException::withMessages([
                'email' => 'This account does not have access to this portal.',
            ]);
        }

        // Check if OTP login is required (platform-level OR school-level toggle)
        $platformOtpEnabled = \Illuminate\Support\Facades\Cache::remember('otp_enabled_for_schools', 60, function () {
            return \App\Models\Setting::where('key', 'otp_enabled_for_schools')->value('value') ?? '0';
        });
        $schoolOtpEnabled = $user->school?->otp_enabled;

        if ($platformOtpEnabled != '1' && !$schoolOtpEnabled) {
            // No OTP required — log the user in directly
            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();
            return $this->loginSucceeded($request, route('dashboard', absolute: false));
        }

        // --- OTP Flow Starts Here ---
        // Generate and store OTP (BUG FIX: cast to string for type-safe comparison)
        $otp = (string) random_int(100000, 999999);
        $user->forceFill([
            'otp' => $otp,
            'otp_expires_at' => now()->addMinutes(5),
        ])->save();

        // Send the notification with full school context for WhatsApp/SMS routing
        try {
            $user->notify(new LoginOtpNotification($otp, $user->school));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('OTP Sending Failed: ' . $e->getMessage());
        }

        // Store the user's ID in the session to know who is verifying
        $request->session()->put('otp_user_id', $user->id);
        $request->session()->put('otp_resend_cooldown', now()->addSeconds(60));

        // Redirect to the OTP verification view
        return $this->loginSucceeded($request, route('otp.verify'));
    }

    /**
     * Complete a successful login for either transport.
     *
     * The fetch-based login form needs the destination as data (it navigates itself);
     * a plain form POST still needs a 302. Note the JSON branch resolves ->intended()
     * too, so a user bounced to the login page from a deep link still lands back there.
     */
    private function loginSucceeded(Request $request, string $fallback): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $redirect = redirect()->intended($fallback);

        if ($request->expectsJson()) {
            return response()->json(['redirect' => $redirect->getTargetUrl()]);
        }

        return $redirect;
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // On a custom school domain, send the user back to that school's login
        // page rather than the public marketing homepage (which '/' resolves to
        // when the school website is enabled). Keeps the post-logout landing a
        // login screen instead of dropping students/staff on the website.
        // Must check is_school_domain, not current_school: ApplySchoolSmtp sets
        // current_school for any logged-in school user, and a central-domain
        // logout should land on the SaaS homepage.
        if (config('app.is_school_domain')) {
            return redirect()->route('login');
        }

        return redirect('/');
    }

    /**
     * Handle quick login for demo purposes.
     */
    public function demoLogin(string $role, Request $request): RedirectResponse
    {
        if (!config('app.demo_mode')) {
            abort(404);
        }

        $roleMap = [
            'superadmin' => 'superadmin',
            // Group/Branch admin — same user_type as superadmin, distinguished by
            // the is_restricted_admin flag below.
            'branchadmin' => 'superadmin',
            'schooladmin' => 'school_admin',
            'teacher' => 'teacher',
            'accountant' => 'Accountant',
            'student' => 'student',
            // The student and parent portals are the same surface, so one button
            // covers both and lands on the parent account.
            'parent' => 'parent',
        ];

        $role = strtolower($role);
        $userType = $roleMap[$role] ?? null;

        if (!$userType) {
            return back()->with('error', "Invalid demo role specified.");
        }

        $currentSchool = config('app.current_school');
        $query = User::where('user_type', $userType);

        if ($userType === 'superadmin') {
            // Root and Branch demos both live in user_type='superadmin'; without
            // this the Super Admin button could hand out a scoped branch account
            // (or vice versa) depending purely on row order.
            $query->where('is_restricted_admin', $role === 'branchadmin');
        } else {
            // Scope to current school, or default to school_id=1 for demo
            $schoolId = $currentSchool ? $currentSchool->id : 1;
            $query->where('school_id', $schoolId);
        }

        $user = $query->first();

        if (!$user) {
            // Report the role that was asked for, not the underlying user_type —
            // "no Superadmin found" is misleading when Branch Admin was clicked.
            $friendlyRole = $role === 'branchadmin'
                ? 'Branch Admin'
                : ucfirst(str_replace('_', ' ', $userType));

            return back()->with('error', "No active user found for role: {$friendlyRole}");
        }

        // Initialize Student Session for Parents/Students
        if (in_array(strtolower($userType), ['student', 'parent'])) {
            if (!$this->initializeStudentSession($user)) {
                return back()->with('error', "No active student records found for this account.");
            }
        }

        // --- TENANT PROTECTION ---
        // If accessed via custom domain, ensure user belongs to this school
        $currentSchool = config('app.current_school');
        if ($currentSchool && $user->school_id != $currentSchool->id && $user->user_type !== 'superadmin') {
            return back()->with('error', "This account does not have access to this portal.");
        }

        Auth::login($user, true); // Log in and remember
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}

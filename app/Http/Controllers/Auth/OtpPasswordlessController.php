<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpLoginService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class OtpPasswordlessController extends Controller
{
    use \App\Traits\HandlesStudentSession;

    public function __construct(
        private readonly OtpLoginService $otpService
    ) {}

    /**
     * Step 1: Handle OTP request from web form.
     * POST /otp-login/request (web)
     */
    public function requestOtp(Request $request)
    {
        $request->validate([
            'identifier' => 'required|string|min:3|max:100',
        ]);

        $identifier = trim($request->identifier);

        // Resolve phone/email → users (all contexts for web)
        $results = $this->otpService->resolveUsers($identifier, 'all');

        if ($results->isEmpty()) {
            throw ValidationException::withMessages([
                'identifier' => 'No account found for this phone number or email.',
            ]);
        }

        // Multiple accounts — store in session and show picker
        if ($results->count() > 1) {
            $accounts = $results->map(fn(array $item) => [
                'user_id'     => $item['user']->id,
                'school_name' => $item['school_name'],
                'user_type'   => $item['user_type'],
            ])->values()->toArray();

            session([
                'otp_passwordless_identifier' => $identifier,
                'otp_passwordless_accounts'   => $accounts,
            ]);

            return back()->with('otp_picker', true);
        }

        // Single account — send OTP directly
        $account = $results->first();
        $user = $account['user'];
        $phone = $account['phone'];

        $sendResult = $this->otpService->sendOtp($user, $phone);

        if (!$sendResult['otp_sent']) {
            throw ValidationException::withMessages([
                'identifier' => $sendResult['error'] ?? 'Failed to send OTP.',
            ]);
        }

        $this->otpService->setResendCooldown($user);

        session([
            'otp_passwordless_user_id'    => $user->id,
            'otp_passwordless_identifier' => $identifier,
            'otp_resend_cooldown'         => now()->addSeconds(60),
        ]);
        session()->forget('otp_passwordless_accounts');

        return back()->with([
            'otp_sent'        => true,
            'otp_channels'    => implode(' & ', array_map('ucfirst', $sendResult['channels'])),
            'otp_masked'      => $sendResult['masked_contact'],
        ]);
    }

    /**
     * Step 1b: Select account from multi-school picker.
     * POST /otp-login/select (web)
     */
    public function selectAccount(Request $request)
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $identifier = session('otp_passwordless_identifier');
        if (!$identifier) {
            return redirect()->route('login')->with('error', 'Session expired. Please try again.');
        }

        $user = User::with('school')->find($request->user_id);
        if (!$user) {
            return redirect()->route('login')->with('error', 'Account not found.');
        }

        // Resolve phone for this user
        $results = $this->otpService->resolveUsers($identifier, 'all');
        $match = $results->first(fn(array $item) => $item['user']->id === $user->id);
        $phone = $match['phone'] ?? null;

        $sendResult = $this->otpService->sendOtp($user, $phone);

        if (!$sendResult['otp_sent']) {
            throw ValidationException::withMessages([
                'identifier' => $sendResult['error'] ?? 'Failed to send OTP.',
            ]);
        }

        $this->otpService->setResendCooldown($user);

        session([
            'otp_passwordless_user_id' => $user->id,
            'otp_resend_cooldown'      => now()->addSeconds(60),
        ]);
        session()->forget('otp_passwordless_accounts');

        return redirect()->route('login')->with([
            'otp_sent'     => true,
            'otp_channels' => implode(' & ', array_map('ucfirst', $sendResult['channels'])),
            'otp_masked'   => $sendResult['masked_contact'],
        ]);
    }

    /**
     * Step 2: Verify OTP and log in.
     * POST /otp-login/verify (web)
     */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required|string|min:4|max:8',
        ]);

        $userId = session('otp_passwordless_user_id');
        if (!$userId) {
            return redirect()->route('login')->with('error', 'Session expired. Please try again.');
        }

        $user = User::with('school')->find($userId);
        if (!$user) {
            return redirect()->route('login')->with('error', 'Account not found.');
        }

        $result = $this->otpService->verifyOtp($user, $request->otp);

        if (!$result['success']) {
            throw ValidationException::withMessages([
                'otp' => $result['error'],
            ]);
        }

        // Initialize student session for parents/students
        if (in_array($user->user_type, ['student', 'parent'])) {
            if (!$this->initializeStudentSession($user)) {
                session()->forget(['otp_passwordless_user_id', 'otp_passwordless_identifier', 'otp_passwordless_accounts']);
                throw ValidationException::withMessages([
                    'otp' => 'No active student records found for this account.',
                ]);
            }
        }

        // Tenant protection
        $currentSchool = config('app.current_school');
        if ($currentSchool && $user->school_id != $currentSchool->id && $user->user_type !== 'superadmin') {
            session()->forget(['otp_passwordless_user_id', 'otp_passwordless_identifier', 'otp_passwordless_accounts']);
            throw ValidationException::withMessages([
                'otp' => 'This account does not have access to this portal.',
            ]);
        }

        // Block staff whose employment has ended (suspended / resigned / terminated).
        // Users without a staff record — e.g. the main school admin — are unaffected.
        if ($user->isAccessRevoked()) {
            session()->forget(['otp_passwordless_user_id', 'otp_passwordless_identifier', 'otp_passwordless_accounts']);
            throw ValidationException::withMessages([
                'otp' => 'Your account has been deactivated. Please contact administration.',
            ]);
        }

        // Clean up session
        session()->forget(['otp_passwordless_user_id', 'otp_passwordless_identifier', 'otp_passwordless_accounts', 'otp_resend_cooldown']);

        // Log the user in
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Abandon the passwordless flow and return to the password form.
     * POST /otp-login/cancel
     *
     * The OTP keys are persistent session data, not flashes, so without this a user who
     * starts the flow and changes their mind (wrong number, never received the code) is
     * stuck on the OTP step every time they load the login page.
     */
    public function cancel(Request $request)
    {
        session()->forget([
            'otp_passwordless_user_id',
            'otp_passwordless_identifier',
            'otp_passwordless_accounts',
            'otp_resend_cooldown',
        ]);

        return redirect()->route('login');
    }

    /**
     * Resend OTP for passwordless login.
     * POST /otp-login/resend-web
     */
    public function resendOtp(Request $request)
    {
        $userId = session('otp_passwordless_user_id');
        if (!$userId) {
            return redirect()->route('login')->with('error', 'Session expired.');
        }

        $cooldown = session('otp_resend_cooldown');
        if ($cooldown && now()->isBefore($cooldown)) {
            $secondsLeft = (int) now()->diffInSeconds($cooldown);
            return back()->with('error', "Please wait {$secondsLeft} seconds before requesting a new OTP.");
        }

        $user = User::with('school')->find($userId);
        $identifier = session('otp_passwordless_identifier', '');

        $results = $this->otpService->resolveUsers($identifier, 'all');
        $match = $results->first(fn(array $item) => $item['user']->id === $user->id);
        $phone = $match['phone'] ?? null;

        $sendResult = $this->otpService->sendOtp($user, $phone);

        if (!$sendResult['otp_sent']) {
            return back()->with('error', $sendResult['error'] ?? 'Failed to resend OTP.');
        }

        $this->otpService->setResendCooldown($user);
        session(['otp_resend_cooldown' => now()->addSeconds(60)]);

        return back()->with([
            'otp_sent'     => true,
            'success'      => 'A new OTP has been sent.',
            'otp_channels' => implode(' & ', array_map('ucfirst', $sendResult['channels'])),
            'otp_masked'   => $sendResult['masked_contact'],
        ]);
    }
}

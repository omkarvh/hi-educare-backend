<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class OtpController extends Controller
{
    use \App\Traits\HandlesStudentSession;

    /**
     * Show the OTP verification form.
     */
    public function create()
    {
        if (!session()->has('otp_user_id')) {
            return redirect()->route('login');
        }

        $user = User::find(session('otp_user_id'));
        $maskedPhone = null;

        if ($user) {
            // Resolve phone for display hint
            $phone = $user->school->phone ?? optional($user->staff)->phone ?? null;
            if ($phone && strlen($phone) >= 4) {
                $maskedPhone = str_repeat('•', strlen($phone) - 4) . substr($phone, -4);
            }
        }

        return view('auth.otp-verify', [
            'maskedPhone' => $maskedPhone,
            'canResendAt' => session('otp_resend_cooldown'),
        ]);
    }

    /**
     * Handle the OTP submission and log the user in.
     */
    public function store(Request $request)
    {
        $request->validate(['otp' => 'required|numeric']);

        $userId = session('otp_user_id');
        if (!$userId) {
            return redirect()->route('login');
        }

        $user = User::findOrFail($userId);

        // Validate the dynamic OTP.
        // BUG FIX: Use explicit string cast for both sides to prevent type mismatch
        $isDynamicOtp = $user->otp !== null
            && (string) $user->otp === (string) $request->otp
            && $user->otp_expires_at
            && now()->isBefore($user->otp_expires_at);

        if (!$isDynamicOtp) {
            throw ValidationException::withMessages([
                'otp' => 'The provided OTP is invalid or has expired.',
            ]);
        }

        // --- OTP is valid ---

        // BUG FIX: Only initialize student session for student/parent users
        if (in_array($user->user_type, ['student', 'parent'])) {
            if (!$this->initializeStudentSession($user)) {
                session()->forget('otp_user_id');
                throw ValidationException::withMessages([
                    'otp' => 'No active student records found for this account.',
                ]);
            }
        }

        // Block staff whose employment has ended (suspended / resigned / terminated).
        // Users without a staff record — e.g. the main school admin — are unaffected.
        if ($user->isAccessRevoked()) {
            session()->forget('otp_user_id');
            throw ValidationException::withMessages([
                'otp' => 'Your account has been deactivated. Please contact administration.',
            ]);
        }

        // BUG FIX: Capture redirect URL BEFORE session regeneration
        $redirectUrl = session('post_otp_redirect');
        $isRegistration = session('otp_is_registration', false);

        // Clear OTP data from database
        $user->forceFill([
            'otp' => null,
            'otp_expires_at' => null,
        ])->save();

        // Fire Registered event if this was a registration OTP (not login)
        if ($isRegistration) {
            event(new \Illuminate\Auth\Events\Registered($user));
        }

        // Log the user in
        Auth::login($user);

        // Clean up session BEFORE regeneration
        session()->forget(['otp_user_id', 'post_otp_redirect', 'otp_is_registration', 'otp_resend_cooldown']);
        $request->session()->regenerate();

        // BUG FIX: Handle dual verification — if email verification is also pending,
        // redirect to the email verification notice instead of dashboard
        if (!$user->hasVerifiedEmail() && $user->user_type === 'school_admin') {
            return redirect()->route('verification.notice')
                ->with('success', 'Phone verified! Please also verify your email address.');
        }

        return redirect($redirectUrl ?? route('dashboard', [], false));
    }

    /**
     * Resend the OTP to the user's registered channels.
     */
    public function resend(Request $request)
    {
        $userId = session('otp_user_id');
        if (!$userId) {
            return redirect()->route('login');
        }

        // Throttle: allow resend only every 60 seconds
        $cooldown = session('otp_resend_cooldown');
        if ($cooldown && now()->isBefore($cooldown)) {
            $secondsLeft = (int) now()->diffInSeconds($cooldown);
            return back()->with('error', "Please wait {$secondsLeft} seconds before requesting a new OTP.");
        }

        $user = User::findOrFail($userId);

        // Generate new OTP
        $otp = (string) random_int(100000, 999999);
        $user->forceFill([
            'otp' => $otp,
            'otp_expires_at' => now()->addMinutes(10),
        ])->save();

        // Send notification
        try {
            $phone = $user->school->phone ?? optional($user->staff)->phone ?? null;
            $user->notify(new \App\Notifications\LoginOtpNotification(
                $otp,
                $user->school,
                $phone
            ));
        } catch (\Exception $e) {
            Log::error('OTP Resend Failed: ' . $e->getMessage());
        }

        // Set cooldown
        session(['otp_resend_cooldown' => now()->addSeconds(60)]);

        return back()->with('success', 'A new OTP has been sent to your registered contact.');
    }
}

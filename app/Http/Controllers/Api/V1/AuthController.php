<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Notifications\LoginOtpNotification; // ✅ 1. IMPORT THE NOTIFICATION CLASS

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'username'    => 'required|string',
            'password'    => 'required|string',
            'otp'         => 'nullable|string',
            'device_name' => 'required|string',
            'device_uuid' => 'nullable|string|max:64',
        ]);

        // Resolve email / admission no / staff ID card to exactly one account.
        // Shared with the web guard so both surfaces accept the same identifiers.
        //
        // Note this also picks up students by admission_no, which the previous
        // implementation here never did — it only ever checked email, then staff.
        $result = app(\App\Services\Auth\LoginIdentifierResolver::class)->resolve(
            (string) $request->username,
            (string) $request->password,
        );

        if ($result['reason'] === \App\Services\Auth\LoginIdentifierResolver::AMBIGUOUS) {
            throw ValidationException::withMessages([
                'username' => ['This ID is registered at more than one school. Please sign in with your email address instead.'],
            ]);
        }

        $user = $result['user'];

        if (!$user) {
            throw ValidationException::withMessages([
                'username' => ['The provided credentials do not match our records.'],
            ]);
        }

        // =========================================================================
        // STRICT AUTHORIZATION GUARD FOR APPS
        // =========================================================================
        // Prevent Disabled Students / Parents without Active Children from Logging in
        if ($user->user_type === 'student') {
            $student = \App\Models\Student::where('user_id', $user->id)->first();
            if (!$student || $student->status !== 'active') {
                throw ValidationException::withMessages([
                    'username' => ['Account disabled. Contact administration.'],
                ]);
            }
        } elseif ($user->user_type === 'parent') {
            $hasActiveChild = \App\Models\Student::where('status', 'active')
                ->where(function ($query) use ($user) {
                    $query->where('guardian_email', $user->email)
                        ->orWhere('parent_email', $user->email)
                        ->orWhere('user_id', $user->id); // For legacy compatibility
                })->exists();

            if (!$hasActiveChild) {
                throw ValidationException::withMessages([
                    'username' => ['No active students found. Account suspended.'],
                ]);
            }
        }

        // Block staff whose employment has ended (suspended / resigned / terminated).
        // Users without a staff record — e.g. the main school admin — are unaffected.
        if ($user->isAccessRevoked()) {
            throw ValidationException::withMessages([
                'username' => ['Account disabled. Contact administration.'],
            ]);
        }

        // NOTE: Device binding is intentionally NOT enforced at login — staff may
        // log in from any device to use the app. The binding is enforced only when
        // marking attendance (see SelfAttendanceController@punch), so a genuine
        // device change never locks a staff member out of the whole app.

        // ✅ 2. OTP LOGIC (COMMENTED OUT FOR FUTURE APP IMPLEMENTATION)
        /*
        // Check if OTP login is required (platform-level OR school-level toggle)
        $platformOtpEnabled = \App\Models\Setting::where('key', 'otp_enabled_for_schools')->value('value') ?? '0';
        $otpRequired = ($platformOtpEnabled == '1' || $user->school?->otp_enabled) && $user->user_type !== 'superadmin';

        if ($otpRequired) {

            // This is the SECOND request, when the user has submitted the OTP
            if ($request->filled('otp')) {
                $isDynamicOtp = $user->otp && ((string) $user->otp === (string) $request->otp) && now()->isBefore($user->otp_expires_at);

                if (!$isDynamicOtp) {
                    throw ValidationException::withMessages(['otp' => 'The provided OTP is invalid or has expired.']);
                }

                // OTP is valid, clear it from the database before proceeding
                $user->forceFill(['otp' => null, 'otp_expires_at' => null])->save();
            }
            // This is the FIRST request, with only username and password
            else {
                // Generate and store a dynamic OTP
                $otp = (string) random_int(100000, 999999);
                $user->forceFill([
                    'otp' => $otp,
                    'otp_expires_at' => now()->addMinutes(5),
                ])->save();

                // Send the OTP notification with school context for WhatsApp
                try {
                    $user->notify(new LoginOtpNotification($otp, $user->school));
                } catch (\Exception $e) {
                    // Log error if mail fails, but don't block the login flow
                    \Illuminate\Support\Facades\Log::error('API OTP Sending Failed: ' . $e->getMessage());
                }

                // Signal to the app that the OTP screen is required
                return response()->json([
                    'message' => 'OTP required.',
                    'otp_required' => true,
                ], 200);
            }
        }
        */

        // --- If all checks pass, issue the token ---
        //
        // Revoke only THIS device's previous token, not every token the user has.
        // The old `$user->tokens()->delete()` meant signing in on a phone silently
        // signed the same person out of their tablet — parents routinely use both.
        // Re-logging in on the same device still replaces that device's stale token,
        // so nothing accumulates.
        $user->tokens()->where('name', $request->device_name)->delete();

        $token = $user->createToken($request->device_name)->plainTextToken;
        $user->load('school', 'staff');

        // --- Fetch Firebase config if enabled ---
        $firebaseConfig = null;
        if ($user->school?->fcm_enabled) {
            $fcmService = app(\App\Services\FcmService::class);
            if ($fcmService->isConfigured()) {
                // Per-school (white-label) app config, falling back to global.
                $firebaseConfig = $fcmService->appConfigFor($user->school, \App\Services\FcmService::appForUser($user));
            }
        }

        // Resolved white-label branding for this user's school AND the app they
        // logged in from (parent/student → parent app, everyone else → staff),
        // reusing the same app-for-user rule as the Firebase config above.
        // Additive key; older app builds simply ignore it. Never throws.
        $branding = app(\App\Services\BrandingService::class)
            ->resolveCached($user->school, \App\Services\FcmService::appForUser($user));

        return response()->json([
            'message'         => 'Login successful',
            'token'           => $token,
            'user'            => new UserResource($user),
            'otp_required'    => false,
            'firebase_config' => $firebaseConfig,
            'branding'        => $branding,
        ]);
    }

    /**
     * Log the user out of the application.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Successfully logged out']);
    }

    /**
     * Update the user's password.
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password'     => 'required|min:8|confirmed',
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The provided current password does not match our records.'],
            ]);
        }

        $user->update([
            'password' => Hash::make($request->new_password),
        ]);

        return response()->json([
            'message' => 'Password updated successfully.',
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Services\OtpLoginService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OtpLoginController extends Controller
{
    public function __construct(
        private readonly OtpLoginService $otpService
    ) {}

    /**
     * Check if OTP login is enabled (platform or school level).
     * For pre-auth context (no user yet), we check platform-level.
     * For post-resolve context, we also check the user's school.
     */
    private function isOtpLoginEnabled(?\App\Models\User $user = null): bool
    {
        $platformEnabled = \Illuminate\Support\Facades\Cache::remember('otp_enabled_for_schools', 60, function () {
            return \App\Models\Setting::where('key', 'otp_enabled_for_schools')->value('value') ?? '0';
        });

        if ($platformEnabled == '1') {
            return true;
        }

        // Check school-level toggle if user is known
        if ($user?->school?->otp_enabled) {
            return true;
        }

        return false;
    }

    /**
     * Step 1: Request OTP.
     * POST /api/v1/otp-login/request
     * Body: { identifier: "9876543210", app: "parent|staff" }
     */
    public function requestOtp(Request $request): JsonResponse
    {
        \Illuminate\Support\Facades\Log::info('OTP Request Started', [
            'identifier' => $request->identifier,
            'app'        => $request->app,
            'ip'         => $request->ip(),
        ]);

        try {
            $request->validate([
                'identifier' => 'required|string|min:3|max:100',
                'app'        => 'nullable|string|in:parent,staff',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Illuminate\Support\Facades\Log::error('OTP Validation Failed', $e->errors());
            throw $e;
        }

        $identifier = trim($request->identifier);
        $appContext = $request->input('app', 'parent');

        // Resolve phone/email → users
        $results = $this->otpService->resolveUsers($identifier, $appContext);

        \Illuminate\Support\Facades\Log::info('OTP Resolution complete', [
            'count' => $results->count(),
        ]);

        if ($results->isEmpty()) {
            return response()->json([
                'otp_sent' => false,
                'error'    => 'No account found for this phone number or email. Please contact your school.',
            ], 404);
        }

        // Multiple accounts — let the app show a school picker
        if ($results->count() > 1) {
            return response()->json([
                'otp_sent'          => false,
                'multiple_accounts' => true,
                'accounts'          => $results->map(fn($item) => [
                    'user_id'     => $item['user']->id,
                    'school_name' => $item['school_name'] ?? 'Unknown',
                    'user_type'   => $item['user_type'] ?? 'student',
                ])->values()->all(),
            ], 200);
        }

        // Single account — send OTP directly
        $account = $results->first();
        $user = $account['user'];
        $phone = $account['phone'];

        // Check toggle only for the final targeted user
        if (!$this->isOtpLoginEnabled($user)) {
            return response()->json([
                'otp_sent'      => false,
                'otp_available' => false,
                'error'         => 'OTP login is not enabled for your school. Please use password login.',
            ], 403);
        }

        $sendResult = $this->otpService->sendOtp($user, $phone);

        if (!$sendResult['otp_sent']) {
            return response()->json([
                'otp_sent' => false,
                'error'    => $sendResult['error'] ?? 'Could not send OTP.',
            ], 429);
        }

        $this->otpService->setResendCooldown($user);

        return response()->json([
            'otp_sent'        => true,
            'user_id'         => $user->id,
            'channels'        => $sendResult['channels'],
            'masked_contact'  => $sendResult['masked_contact'],
            'expires_in'      => $sendResult['expires_in'],
            'resend_cooldown' => 60,
        ], 200);
    }

    /**
     * Step 2: Verify OTP and issue token.
     * POST /api/v1/otp-login/verify
     * Body: { identifier: "9876543210", otp: "482916", user_id?: 42 }
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $request->validate([
            'identifier' => 'required|string|min:3|max:100',
            'otp'        => 'required|string|min:4|max:8',
            'user_id'    => 'nullable|integer|exists:users,id',
            'app'        => 'nullable|string|in:parent,staff',
        ]);

        $identifier = trim($request->identifier);
        $appContext = $request->input('app', 'parent');

        // If user_id is provided (from multi-school picker), use it directly
        if ($request->filled('user_id')) {
            $user = \App\Models\User::find($request->user_id);
        } else {
            // Re-resolve to get the user
            $results = $this->otpService->resolveUsers($identifier, $appContext);

            if ($results->isEmpty()) {
                return response()->json([
                    'error' => 'No account found for this identifier.',
                ], 404);
            }

            if ($results->count() > 1) {
                return response()->json([
                    'error'             => 'Multiple accounts found. Please specify user_id.',
                    'multiple_accounts' => true,
                    'accounts'          => $results->map(fn(array $item) => [
                        'user_id'     => $item['user']->id,
                        'school_name' => $item['school_name'],
                        'user_type'   => $item['user_type'],
                    ])->values()->toArray(),
                ], 400);
            }

            $user = $results->first()['user'];
        }

        if (!$user) {
            return response()->json(['error' => 'User not found.'], 404);
        }

        // App context guard — prevent staff users from logging into parent app and vice-versa
        $forbiddenTypes = $appContext === 'parent'
            ? ['superadmin']
            : ['student', 'parent'];

        if (in_array($user->user_type, $forbiddenTypes)) {
            $appLabel = $appContext === 'parent' ? 'Parent/Student' : 'Staff';
            return response()->json([
                'error' => "This account cannot be used with the {$appLabel} app.",
            ], 403);
        }

        // Verify OTP
        $result = $this->otpService->verifyOtp($user, $request->otp);

        if (!$result['success']) {
            $status = isset($result['locked_until']) ? 423 : 422;
            return response()->json([
                'error'        => $result['error'],
                'locked_until' => $result['locked_until'] ?? null,
            ], $status);
        }

        return response()->json([
            'message'         => 'Login successful',
            'token'           => $result['token'],
            'user'            => new UserResource($result['user']),
            'otp_required'    => false,
            'firebase_config' => $result['firebase_config'],
        ], 200);
    }

    /**
     * Resend OTP with cooldown enforcement.
     * POST /api/v1/otp-login/resend
     * Body: { identifier: "9876543210", user_id?: 42, app?: "parent" }
     */
    public function resendOtp(Request $request): JsonResponse
    {
        $request->validate([
            'identifier' => 'required|string|min:3|max:100',
            'user_id'    => 'nullable|integer|exists:users,id',
            'app'        => 'nullable|string|in:parent,staff',
        ]);

        $identifier = trim($request->identifier);
        $appContext = $request->input('app', 'parent');

        // Resolve user
        if ($request->filled('user_id')) {
            $user = \App\Models\User::find($request->user_id);
            $phone = null;

            // Re-resolve to get the phone
            $results = $this->otpService->resolveUsers($identifier, $appContext);
            $match = $results->first(fn(array $item) => $item['user']->id === $user->id);
            $phone = $match['phone'] ?? null;
        } else {
            $results = $this->otpService->resolveUsers($identifier, $appContext);

            if ($results->isEmpty() || $results->count() > 1) {
                return response()->json([
                    'error' => 'Cannot determine account. Please provide user_id.',
                ], 400);
            }

            $account = $results->first();
            $user = $account['user'];
            $phone = $account['phone'];
        }

        if (!$user) {
            return response()->json(['error' => 'User not found.'], 404);
        }

        // Check cooldown
        if (!$this->otpService->canResend($user)) {
            return response()->json([
                'otp_sent'        => false,
                'error'           => 'Please wait before requesting a new OTP.',
                'resend_cooldown' => $this->otpService->getResendCooldown($user),
            ], 429);
        }

        // Send new OTP
        $result = $this->otpService->sendOtp($user, $phone);

        if (!$result['otp_sent']) {
            return response()->json($result, 429);
        }

        $this->otpService->setResendCooldown($user);

        return response()->json([
            'otp_sent'        => true,
            'channels'        => $result['channels'],
            'masked_contact'  => $result['masked_contact'],
            'expires_in'      => $result['expires_in'],
            'resend_cooldown' => 60,
        ], 200);
    }

    /**
     * Check if passwordless OTP login is available.
     * GET /api/v1/otp-login/check
     * Apps call this on startup to show/hide OTP login option.
     */
    public function checkAvailability(): JsonResponse
    {
        $platformEnabled = \Illuminate\Support\Facades\Cache::remember('otp_enabled_for_schools', 60, function () {
            return \App\Models\Setting::where('key', 'otp_enabled_for_schools')->value('value') ?? '0';
        });

        return response()->json([
            'otp_available' => $platformEnabled == '1',
        ]);
    }
}

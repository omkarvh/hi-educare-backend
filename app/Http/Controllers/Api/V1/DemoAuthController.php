<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * One-tap demo login for the mobile apps.
 *
 * Mirrors the web "Quick Access" buttons (AuthenticatedSessionController@demoLogin)
 * but issues a Sanctum token instead of a session, so the parent & staff apps can
 * skip the credential form on a demo server. EVERY endpoint here is hard-gated on
 * config('app.demo_mode') — on a real (non-demo) deployment /demo/login 404s and
 * /demo/config simply reports demo_mode:false, so no app ever shows the buttons.
 */
class DemoAuthController extends Controller
{
    /** Public → apps read this on the login screen to decide whether to show the grid. */
    public function config(): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'demo_mode' => (bool) config('app.demo_mode'),
        ]);
    }

    /**
     * Pick a seeded demo account for the requested role and issue a token.
     * Returns the SAME payload shape as AuthController@login so the apps' existing
     * token-storage / navigation code works unchanged.
     */
    public function login(Request $request)
    {
        if (!config('app.demo_mode')) {
            abort(404);
        }

        $request->validate([
            'role'        => 'required|string',
            'device_name' => 'nullable|string',
        ]);

        $roleMap = [
            'parent'      => 'parent',
            'student'     => 'student',
            'teacher'     => 'teacher',
            'schooladmin' => 'school_admin',
            'accountant'  => 'Accountant',
        ];

        $userType = $roleMap[strtolower($request->role)] ?? null;
        if (!$userType) {
            throw ValidationException::withMessages([
                'role' => ['Invalid demo role specified.'],
            ]);
        }

        // No tenant/domain context on the API → default to the primary demo school,
        // matching the web demo-login behaviour.
        $currentSchool = config('app.current_school');
        $schoolId = $currentSchool ? $currentSchool->id : 1;

        $user = $this->pickDemoUser($userType, $schoolId);

        if (!$user) {
            $friendlyRole = ucfirst(str_replace('_', ' ', $userType));
            throw ValidationException::withMessages([
                'role' => ["No demo {$friendlyRole} account is available on this server."],
            ]);
        }

        // --- Issue token (same tail as AuthController@login) ---
        $user->tokens()->delete();
        $token = $user->createToken($request->input('device_name', 'demo_app'))->plainTextToken;
        $user->load('school', 'staff');

        $firebaseConfig = null;
        if ($user->school?->fcm_enabled) {
            $fcmService = app(\App\Services\FcmService::class);
            if ($fcmService->isConfigured()) {
                $firebaseConfig = $fcmService->appConfigFor($user->school, \App\Services\FcmService::appForUser($user));
            }
        }

        // Per-app brand, same app-for-user rule as the Firebase config above.
        $branding = app(\App\Services\BrandingService::class)
            ->resolveCached($user->school, \App\Services\FcmService::appForUser($user));

        return response()->json([
            'message'         => 'Demo login successful',
            'token'           => $token,
            'user'            => new UserResource($user),
            'otp_required'    => false,
            'firebase_config' => $firebaseConfig,
            'branding'        => $branding,
            'demo'            => true,
        ]);
    }

    /**
     * Choose a usable demo user for the role. Parents must have an active child
     * (the parent app rejects accounts without one), so we filter for that; other
     * roles just take the first non-revoked account in the school.
     */
    private function pickDemoUser(string $userType, int $schoolId): ?User
    {
        if ($userType === 'parent') {
            return User::where('user_type', 'parent')
                ->where('school_id', $schoolId)
                ->whereExists(function ($q) {
                    $q->select(\Illuminate\Support\Facades\DB::raw(1))
                        ->from('students')
                        ->where('students.status', 'active')
                        ->where(function ($sub) {
                            $sub->whereColumn('students.guardian_email', 'users.email')
                                ->orWhereColumn('students.parent_email', 'users.email')
                                ->orWhereColumn('students.user_id', 'users.id');
                        });
                })
                ->first();
        }

        if ($userType === 'student') {
            return User::where('user_type', 'student')
                ->where('school_id', $schoolId)
                ->whereExists(function ($q) {
                    $q->select(\Illuminate\Support\Facades\DB::raw(1))
                        ->from('students')
                        ->where('students.status', 'active')
                        ->whereColumn('students.user_id', 'users.id');
                })
                ->first();
        }

        // Staff roles: first account whose employment is still active.
        return User::where('user_type', $userType)
            ->where('school_id', $schoolId)
            ->get()
            ->first(fn (User $u) => !$u->isAccessRevoked());
    }
}

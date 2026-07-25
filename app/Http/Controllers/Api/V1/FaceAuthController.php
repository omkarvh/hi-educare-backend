<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\FaceVector;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\FaceMatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class FaceAuthController extends Controller
{
    public function __construct(
        private readonly FaceMatchService $faceMatchService,
    ) {}

    // =========================================================================
    // FACE LOGIN (Public — No Auth Required)
    // =========================================================================

    /**
     * Authenticate a user by face vector.
     *
     * The client (Flutter app or web browser) captures the user's face,
     * extracts a 128-d descriptor vector using face-api.js / ONNX,
     * and sends it here. The server compares against all enrolled
     * vectors in the school using Euclidean distance.
     */
    public function login(Request $request): JsonResponse
    {
        // 0. Feature gate — check if face login is enabled by superadmin
        if (!$this->isFaceLoginEnabled()) {
            return response()->json([
                'success' => false,
                'error'   => 'Face login is not enabled on this platform.',
            ], 403);
        }

        // 1. Rate limiting
        if ($this->faceMatchService->isRateLimited($request->ip())) {
            return response()->json([
                'success' => false,
                'error'   => 'Too many attempts. Please wait a moment.',
            ], 429);
        }

        // 2. Validate input
        $request->validate([
            'face_vector'  => 'required|array|min:128|max:128',
            'face_vector.*' => 'required|numeric',
            'school_code'  => 'nullable|string|max:50',
            'device_name'  => 'nullable|string|max:50',
        ]);

        /** @var array<int, float> $probeVector */
        $probeVector = array_map('floatval', $request->input('face_vector'));

        // 3. Vector format validation
        $validation = $this->faceMatchService->validateVector($probeVector);
        if (!$validation['valid']) {
            return response()->json([
                'success' => false,
                'error'   => $validation['error'],
            ], 422);
        }

        // 4. Determine school scope
        $schoolCode = $request->input('school_code');
        $match = null;

        if ($schoolCode) {
            $school = School::where('school_code', $schoolCode)
                ->orWhere('slug', $schoolCode)
                ->first();
            if (!$school) {
                return response()->json([
                    'success' => false,
                    'error'   => 'Invalid school code.',
                ], 404);
            }
            $match = $this->faceMatchService->findMatch($probeVector, $school->id);
        } else {
            // Global search (slower, but works when school_code not provided)
            $match = $this->faceMatchService->findMatchGlobal($probeVector);
        }

        // 5. No match found
        if (!$match) {
            Log::info('FaceAuth: No match found', [
                'ip'          => $request->ip(),
                'school_code' => $schoolCode,
            ]);

            return response()->json([
                'success' => false,
                'error'   => 'No matching face found. Please enroll your face first or try password login.',
            ], 401);
        }

        // 6. Load the matched user
        $user = User::with('school', 'staff')->find($match['user_id']);
        if (!$user) {
            return response()->json([
                'success' => false,
                'error'   => 'User account not found.',
            ], 404);
        }

        // 7. Authorization guard (same as password login)
        $authCheck = $this->checkUserAuthorization($user);
        if ($authCheck !== null) {
            return $authCheck;
        }

        // 8. Issue Sanctum token
        $user->tokens()->delete();
        $deviceName = $request->input('device_name', 'face_login');
        $token = $user->createToken($deviceName)->plainTextToken;

        // 9. Firebase config
        $firebaseConfig = null;
        if ($user->school?->fcm_enabled) {
            $fcmService = app(\App\Services\FcmService::class);
            if ($fcmService->isConfigured()) {
                $firebaseConfig = json_decode(
                    \App\Models\Setting::where('key', 'fcm_app_config')->value('value') ?? '{}',
                    true
                );
            }
        }

        Log::info('FaceAuth: Login successful', [
            'user_id'    => $user->id,
            'confidence' => $match['confidence'],
            'distance'   => $match['distance'],
        ]);

        return response()->json([
            'success'         => true,
            'token'           => $token,
            'user'            => new UserResource($user),
            'confidence'      => $match['confidence'],
            'firebase_config' => $firebaseConfig,
        ]);
    }

    // =========================================================================
    // FACE ENROLLMENT (Authenticated)
    // =========================================================================

    /**
     * Enroll a face vector for the authenticated user.
     * Called after the user has logged in via password/OTP at least once.
     */
    public function enroll(Request $request): JsonResponse
    {
        // Feature gate
        if (!$this->isFaceLoginEnabled()) {
            return response()->json([
                'success' => false,
                'error'   => 'Face login is not enabled on this platform.',
            ], 403);
        }

        $request->validate([
            'face_vector'   => 'required|array|min:128|max:128',
            'face_vector.*' => 'required|numeric',
            'snapshot'      => 'nullable|string', // base64 image for audit
        ]);

        /** @var User $user */
        $user = $request->user();

        /** @var array<int, float> $vector */
        $vector = array_map('floatval', $request->input('face_vector'));

        // Validate vector format
        $validation = $this->faceMatchService->validateVector($vector);
        if (!$validation['valid']) {
            return response()->json([
                'success' => false,
                'error'   => $validation['error'],
            ], 422);
        }

        // Save snapshot if provided
        $snapshotPath = null;
        if ($request->filled('snapshot')) {
            $snapshotPath = $this->saveSnapshot($request->input('snapshot'), $user);
        }

        // Deactivate any existing face vector for this user
        FaceVector::where('user_id', $user->id)->update(['is_active' => false]);

        // Create new enrollment
        FaceVector::create([
            'user_id'       => $user->id,
            'school_id'     => $user->school_id,
            'vector'        => $vector,
            'model_version' => 'faceapi-0.22',
            'source'        => $request->header('X-Client-Type', 'app') === 'web' ? 'web' : 'app',
            'snapshot_path'  => $snapshotPath,
            'is_active'     => true,
        ]);

        Log::info('FaceAuth: Face enrolled', [
            'user_id'   => $user->id,
            'school_id' => $user->school_id,
            'source'    => $request->header('X-Client-Type', 'app'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Face enrolled successfully. You can now use Face Login.',
        ]);
    }

    // =========================================================================
    // ENROLLMENT STATUS (Authenticated & Public)
    // =========================================================================

    /**
     * Public check to see if face login is globally enabled.
     */
    public function checkAvailability(): JsonResponse
    {
        return response()->json([
            'face_login_enabled' => $this->isFaceLoginEnabled(),
        ]);
    }

    /**
     * Check if the authenticated user has an active face enrollment.
     */
    public function status(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $faceVector = FaceVector::where('user_id', $user->id)
            ->where('is_active', true)
            ->first();

        return response()->json([
            'face_login_enabled' => $this->isFaceLoginEnabled(),
            'enrolled'    => $faceVector !== null,
            'enrolled_at' => $faceVector?->created_at?->toIso8601String(),
            'source'      => $faceVector?->source,
        ]);
    }

    // =========================================================================
    // RE-ENROLL / DELETE (Authenticated)
    // =========================================================================

    /**
     * Remove the user's face enrollment.
     */
    public function unenroll(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $deleted = FaceVector::where('user_id', $user->id)->delete();

        Log::info('FaceAuth: Face unenrolled', [
            'user_id' => $user->id,
            'deleted' => $deleted,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Face enrollment removed.',
        ]);
    }

    // =========================================================================
    // SCHOOL LIST FOR FACE LOGIN (Public)
    // =========================================================================

    /**
     * Return schools that have face login enabled (have at least one enrolled face).
     * Used by the app to show a school picker before face login.
     */
    public function schools(): JsonResponse
    {
        $schoolIds = FaceVector::active()
            ->distinct()
            ->pluck('school_id');

        $schools = School::whereIn('id', $schoolIds)
            ->select(['id', 'name', 'school_code', 'logo'])
            ->orderBy('name')
            ->get()
            ->map(function (School $school) {
                return [
                    'id'          => $school->id,
                    'name'        => $school->name,
                    'school_code' => $school->school_code,
                    'logo_url'    => $school->logo ? \App\Support\Media::url($school->logo) : null,
                ];
            });

        return response()->json([
            'schools' => $schools,
        ]);
    }

    // =========================================================================
    // PRIVATE HELPERS
    // =========================================================================

    /**
     * Check if face login is enabled via platform settings.
     */
    private function isFaceLoginEnabled(): bool
    {
        return \App\Models\Setting::where('key', 'face_login_enabled')->value('value') === '1';
    }

    /**
     * Authorization guard matching the logic in AuthController@login.
     */
    private function checkUserAuthorization(User $user): ?JsonResponse
    {
        if ($user->user_type === 'student') {
            $student = Student::where('user_id', $user->id)->first();
            if (!$student || $student->status !== 'active') {
                return response()->json([
                    'success' => false,
                    'error'   => 'Account disabled. Contact administration.',
                ], 403);
            }
        } elseif ($user->user_type === 'parent') {
            $hasActiveChild = Student::where('status', 'active')
                ->where(function ($query) use ($user) {
                    $query->where('guardian_email', $user->email)
                        ->orWhere('parent_email', $user->email)
                        ->orWhere('user_id', $user->id);
                })->exists();

            if (!$hasActiveChild) {
                return response()->json([
                    'success' => false,
                    'error'   => 'No active students found. Account suspended.',
                ], 403);
            }
        }

        return null;
    }

    /**
     * Save a base64 enrollment snapshot to disk.
     */
    private function saveSnapshot(string $base64Data, User $user): ?string
    {
        try {
            // Strip the data URL prefix if present
            $data = $base64Data;
            if (str_contains($data, ',')) {
                $data = explode(',', $data, 2)[1];
            }

            $imageData = base64_decode($data, true);
            if ($imageData === false) {
                return null;
            }

            $date = now()->format('Y-m-d');
            $filename = "face_enrollment_{$user->id}_" . now()->format('His') . '_' . uniqid() . '.jpg';
            $relativePath = "face-enrollments/{$user->school_id}/{$date}/{$filename}";

            Storage::disk('public')->put($relativePath, $imageData);

            return $relativePath;
        } catch (\Throwable $e) {
            Log::error('FaceAuth: Failed to save snapshot', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);

            return null;
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\FaceVector;
use App\Models\School;
use App\Models\Student;
use App\Models\Staff;
use App\Models\User;
use App\Services\FaceMatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FaceVectorController extends Controller
{
    // =========================================================================
    // MANAGEMENT PAGE
    // =========================================================================

    /**
     * Face Vector Management dashboard.
     * Shows all schools with enrollment stats and allows browser-based
     * vector generation for shared hosting environments.
     */
    public function index(Request $request)
    {
        $schoolId = $request->input('school_id');

        // School stats summary
        $schools = School::withoutGlobalScopes()
            ->select(['id', 'name', 'school_code', 'logo'])
            ->withCount([
                'users as total_users' => function ($q) {
                    $q->whereIn('user_type', ['parent', 'student', 'staff', 'school_admin']);
                },
            ])
            ->orderBy('name')
            ->get()
            ->map(function (School $school) {
                $school->enrolled_count = FaceVector::where('school_id', $school->id)
                    ->where('is_active', true)
                    ->count();
                return $school;
            });

        // Server capabilities check
        $nodeAvailable = $this->checkNodeJs();
        $totalEnrolled = FaceVector::where('is_active', true)->count();
        $totalUsers = User::whereIn('user_type', ['parent', 'student', 'staff', 'school_admin'])->count();

        // If a specific school is selected, load users for that school
        $users = collect();
        $selectedSchool = null;

        if ($schoolId) {
            $selectedSchool = School::withoutGlobalScopes()->find($schoolId);

            if ($selectedSchool) {
                // Get students with their photo and face vector status
                $students = Student::withoutGlobalScopes()
                    ->where('school_id', $schoolId)
                    ->where('status', 'active')
                    ->with(['user:id,name,email,user_type', 'user.faceVector'])
                    ->whereNotNull('user_id')
                    ->select(['id', 'user_id', 'school_id', 'first_name', 'last_name', 'photo', 'admission_no'])
                    ->orderBy('first_name')
                    ->get()
                    ->map(function (Student $s) {
                        return [
                            'id'            => $s->user_id,
                            'name'          => $s->first_name . ' ' . $s->last_name,
                            'type'          => 'student',
                            'identifier'    => $s->admission_no,
                            'photo'         => $s->photo,
                            'photo_url'     => $s->photo ? \App\Support\Media::url($s->photo) : null,
                            'has_vector'    => $s->user && $s->user->faceVector !== null,
                            'vector_source' => $s->user?->faceVector?->source,
                            'enrolled_at'   => $s->user?->faceVector?->created_at?->format('d M Y, H:i'),
                        ];
                    });

                // Get staff with their photo and face vector status
                $staffMembers = Staff::withoutGlobalScopes()
                    ->where('school_id', $schoolId)
                    ->with(['user:id,name,email,user_type', 'user.faceVector'])
                    ->whereNotNull('user_id')
                    ->select(['id', 'user_id', 'school_id', 'photo', 'designation'])
                    ->get()
                    ->map(function (Staff $s) {
                        return [
                            'id'            => $s->user_id,
                            'name'          => $s->user?->name ?? 'Staff #' . $s->id,
                            'type'          => 'staff',
                            'identifier'    => $s->designation,
                            'photo'         => $s->photo,
                            'photo_url'     => $s->photo ? \App\Support\Media::url($s->photo) : null,
                            'has_vector'    => $s->user && $s->user->faceVector !== null,
                            'vector_source' => $s->user?->faceVector?->source,
                            'enrolled_at'   => $s->user?->faceVector?->created_at?->format('d M Y, H:i'),
                        ];
                    });

                $users = $students->concat($staffMembers);
            }
        }

        return view('superadmin.face-vectors.index', compact(
            'schools',
            'nodeAvailable',
            'totalEnrolled',
            'totalUsers',
            'users',
            'selectedSchool',
            'schoolId'
        ));
    }

    // =========================================================================
    // BROWSER-BASED VECTOR SAVE (Shared Hosting Fallback)
    // =========================================================================

    /**
     * Save a face vector generated by the browser (face-api.js).
     * This is the shared-hosting fallback — the superadmin's browser runs
     * face-api.js to extract vectors from profile photos, then POSTs
     * the result here.
     */
    public function storeVector(Request $request): JsonResponse
    {
        $request->validate([
            'user_id'     => 'required|integer|exists:users,id',
            'face_vector' => 'required|array|min:128|max:128',
            'face_vector.*' => 'required|numeric',
        ]);

        $user = User::findOrFail($request->input('user_id'));

        /** @var array<int, float> $vector */
        $vector = array_map('floatval', $request->input('face_vector'));

        // Validate
        $service = app(FaceMatchService::class);
        $validation = $service->validateVector($vector);
        if (!$validation['valid']) {
            return response()->json(['success' => false, 'error' => $validation['error']], 422);
        }

        // Deactivate existing
        FaceVector::where('user_id', $user->id)->update(['is_active' => false]);

        // Create
        FaceVector::create([
            'user_id'       => $user->id,
            'school_id'     => $user->school_id,
            'vector'        => $vector,
            'model_version' => 'faceapi-0.22',
            'source'        => 'web',
            'is_active'     => true,
        ]);

        Log::info('FaceVector: Generated via browser', [
            'user_id'   => $user->id,
            'admin'     => auth()->id(),
        ]);

        return response()->json([
            'success'     => true,
            'message'     => 'Face vector saved.',
            'enrolled_at' => now()->format('d M Y, H:i'),
        ]);
    }

    // =========================================================================
    // DELETE / RESET
    // =========================================================================

    /**
     * Remove a user's face vector.
     */
    public function destroy(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => 'required|integer|exists:users,id',
        ]);

        $deleted = FaceVector::where('user_id', $request->input('user_id'))->delete();

        return response()->json([
            'success' => true,
            'message' => "Removed {$deleted} face vector(s).",
        ]);
    }

    // =========================================================================
    // NODE.JS CHECK
    // =========================================================================

    /**
     * AJAX: Check if Node.js is available for cron-based generation.
     */
    public function checkNode(): JsonResponse
    {
        $available = $this->checkNodeJs();
        $version = null;

        if ($available) {
            $version = trim(shell_exec('node --version 2>&1') ?? '');
        }

        return response()->json([
            'available' => $available,
            'version'   => $version,
        ]);
    }

    // =========================================================================
    // RUN CRON MANUALLY
    // =========================================================================

    /**
     * Trigger face:generate-vectors manually from the admin panel.
     */
    public function runCron(Request $request): JsonResponse
    {
        $schoolId = $request->input('school_id');

        try {
            $exitCode = \Illuminate\Support\Facades\Artisan::call('face:generate-vectors', [
                '--school' => $schoolId,
                '--limit'  => 50,
            ]);

            $output = \Illuminate\Support\Facades\Artisan::output();

            return response()->json([
                'success' => $exitCode === 0,
                'output'  => $output,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'output'  => $e->getMessage(),
            ], 500);
        }
    }

    // =========================================================================
    // PRIVATE
    // =========================================================================

    private function checkNodeJs(): bool
    {
        $output = shell_exec('node --version 2>&1');

        return $output !== null && str_starts_with(trim($output), 'v');
    }
}

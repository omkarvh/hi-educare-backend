<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Student;

use App\Http\Controllers\Controller;
use App\Models\FaceVector;
use App\Models\Student;
use App\Services\FaceMatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Search Student by Photo.
 *
 * The browser (face-api.js) turns an uploaded/captured photo into a 128-d
 * descriptor and POSTs it here; we run a 1:N nearest-neighbour search over the
 * school's enrolled face vectors and return a ranked candidate list for a human
 * to confirm. This is an identification aid — it never authenticates or acts on
 * the top hit automatically. Access is permission-gated (students.face_search)
 * and every query is audit-logged; the probe image itself is never persisted.
 */
class FaceSearchController extends Controller
{
    /** How many ranked candidates to surface. */
    private const TOP_K = 5;

    public function __construct(
        private readonly FaceMatchService $faceMatchService,
    ) {}

    /**
     * The capture + results page (tab within the Student Information module).
     */
    public function index(): View
    {
        $schoolId = (int) auth()->user()->school_id;

        return view('school.student.face-search.index', [
            'activeTab'     => 'face-search',
            'enrolledCount' => FaceVector::active()->forSchool($schoolId)->count(),
        ]);
    }

    /**
     * Run the 1:N face search for the current school and return ranked students.
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'face_vector'   => 'required|array|min:128|max:128',
            'face_vector.*' => 'required|numeric',
        ]);

        $schoolId = (int) auth()->user()->school_id;

        /** @var array<int, float> $probe */
        $probe = array_map('floatval', $request->input('face_vector'));

        $validation = $this->faceMatchService->validateVector($probe);
        if (!$validation['valid']) {
            return response()->json(['success' => false, 'error' => $validation['error']], 422);
        }

        $candidates = $this->faceMatchService->findMatches($probe, $schoolId, self::TOP_K);

        // Resolve matched users to students (SchoolScope keeps this to our school).
        // Face vectors can also belong to staff/parents — those are dropped here
        // because this surface only identifies students.
        $userIds = array_column($candidates, 'user_id');

        $students = collect();
        if (!empty($userIds)) {
            $students = Student::whereIn('user_id', $userIds)
                ->with([
                    'currentSession.schoolClass:id,name',
                    'currentSession.section:id,name',
                ])
                ->get()
                ->keyBy('user_id');
        }

        $results = [];
        foreach ($candidates as $c) {
            /** @var Student|null $student */
            $student = $students->get($c['user_id']);
            if ($student === null) {
                continue;
            }

            $results[] = [
                'student_id'   => $student->id,
                'name'         => trim($student->first_name . ' ' . $student->last_name),
                'admission_no' => $student->admission_no,
                'class'        => $student->currentSession?->schoolClass?->name,
                'section'      => $student->currentSession?->section?->name,
                'photo_url'    => $student->photo ? \App\Support\Media::url($student->photo) : null,
                'profile_url'  => route('school.students.show', $student->id),
                'confidence'   => (int) round($c['confidence'] * 100),
                'is_match'     => $c['is_match'],
            ];
        }

        Log::info('FaceSearch: query', [
            'school_id'  => $schoolId,
            'user_id'    => auth()->id(),
            'candidates' => count($candidates),
            'students'   => count($results),
            'top'        => $results[0]['confidence'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'results' => $results,
        ]);
    }

    // =========================================================================
    // ENROLMENT (Phase 3) — school-scoped face-vector generation
    // =========================================================================

    /**
     * Enrolment console: list this school's active students with their photo
     * and face-vector status. The browser (face-api.js) extracts a descriptor
     * from each student photo and POSTs it to storeVector(). This is the
     * school-scoped twin of the superadmin Face Vector Management page — search
     * can only find students whose face vector exists here.
     */
    public function enroll(): View
    {
        $schoolId = (int) auth()->user()->school_id;

        $students = Student::query()
            ->where('status', 'active')
            ->whereNotNull('user_id')
            ->orderBy('first_name')
            ->get(['id', 'user_id', 'first_name', 'last_name', 'photo', 'admission_no']);

        $enrolledUserIds = FaceVector::active()->forSchool($schoolId)->pluck('user_id')->flip();

        $rows = $students->map(function (Student $s) use ($enrolledUserIds) {
            return [
                'user_id'      => (int) $s->user_id,
                'name'         => trim($s->first_name . ' ' . $s->last_name),
                'admission_no' => $s->admission_no,
                'photo_url'    => $s->photo ? \App\Support\Media::url($s->photo) : null,
                'has_vector'   => $enrolledUserIds->has($s->user_id),
            ];
        })->values();

        return view('school.student.face-search.enroll', [
            'activeTab'  => 'face-search',
            'rows'       => $rows,
            'totalCount' => $rows->count(),
            'photoCount' => $rows->filter(fn ($r) => $r['photo_url'] !== null)->count(),
            'doneCount'  => $rows->filter(fn ($r) => $r['has_vector'])->count(),
        ]);
    }

    /**
     * Store a browser-generated face vector for a student in this school.
     * The target MUST resolve to a Student in the current school (SchoolScope),
     * so a school can never enrol a user outside its own tenant.
     */
    public function storeVector(Request $request): JsonResponse
    {
        $request->validate([
            'user_id'       => 'required|integer',
            'face_vector'   => 'required|array|min:128|max:128',
            'face_vector.*' => 'required|numeric',
        ]);

        $schoolId = (int) auth()->user()->school_id;
        $userId   = (int) $request->input('user_id');

        // Tenant + role guard: only an active student of THIS school is enrollable.
        $student = Student::where('user_id', $userId)->first();
        if ($student === null) {
            return response()->json(['success' => false, 'error' => 'Student not found in this school.'], 404);
        }

        /** @var array<int, float> $vector */
        $vector = array_map('floatval', $request->input('face_vector'));

        $validation = $this->faceMatchService->validateVector($vector);
        if (!$validation['valid']) {
            return response()->json(['success' => false, 'error' => $validation['error']], 422);
        }

        // One active vector per user — deactivate any prior enrolment first.
        FaceVector::where('user_id', $userId)->update(['is_active' => false]);

        FaceVector::create([
            'user_id'       => $userId,
            'school_id'     => $schoolId,
            'vector'        => $vector,
            'model_version' => 'faceapi-0.22',
            'source'        => 'web',
            'is_active'     => true,
        ]);

        Log::info('FaceSearch: vector enrolled', [
            'user_id'   => $userId,
            'school_id' => $schoolId,
            'by'        => auth()->id(),
        ]);

        return response()->json([
            'success'     => true,
            'enrolled_at' => now()->format('d M Y, H:i'),
        ]);
    }
}

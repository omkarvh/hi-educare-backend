<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PromoteStudentController extends Controller
{
    public function index(Request $request)
    {
        $classes = SchoolClass::all();
        $contextSessionId = \App\Support\AcademicContext::getSessionId();
        $currentSession = $contextSessionId 
            ? AcademicSession::find($contextSessionId) 
            : AcademicSession::where('is_current', true)->first();
            
        $sessions = AcademicSession::where('id', '!=', $currentSession ? $currentSession->id : 0)->get();
        $students = collect();

        if (!$currentSession) {
            return view('school.academics.promote.index', compact('classes', 'sessions', 'students', 'currentSession'))
                ->with('error', 'No active academic session found. Please set a current session in the Academics module.');
        }

        if ($request->filled('class_id') && $request->filled('section_id')) {
            // Find students in this class/section for the current session (both active and already promoted)
            $students = Student::whereHas('sessions', function ($query) use ($request, $currentSession) {
                $query->where('academic_session_id', $currentSession->id)
                    ->where('school_class_id', $request->class_id)
                    ->where('section_id', $request->section_id)
                    ->where('status', 'active');
            })
            ->with(['sessions' => function ($q) use ($currentSession) {
                $q->where('academic_session_id', $currentSession->id);
            }])
            ->orderBy('first_name')
            ->get();
        }

        return view('school.academics.promote.index', compact('classes', 'sessions', 'students', 'currentSession'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'promote_to_session_id' => 'required|exists:academic_sessions,id',
            'promote_to_class_id' => 'required|exists:school_classes,id',
            'promote_to_section_id' => 'required|exists:sections,id',
            'student_ids' => 'required|array|min:1',
        ]);

        $contextSessionId = \App\Support\AcademicContext::getSessionId();
        $currentSession = $contextSessionId 
            ? AcademicSession::findOrFail($contextSessionId) 
            : AcademicSession::where('is_current', true)->firstOrFail();
            
        $targetSession = AcademicSession::findOrFail($request->promote_to_session_id);
        $targetClass = SchoolClass::findOrFail($request->promote_to_class_id);

        // SECURITY: Ensure all student IDs belong to the authenticated school.
        $studentIds = array_unique($request->student_ids);
        $ownedStudentCount = Student::whereIn('id', $studentIds)->count();

        if ($ownedStudentCount !== count($studentIds)) {
            abort(403, 'Unauthorized student ID detected in promotion request.');
        }

        // GUARD: Prevent promoting to the same session
        if ($request->promote_to_session_id == $currentSession->id) {
            return redirect()->back()
                ->with('error', 'Cannot promote students to the same session they are currently in.');
        }

        $promotedCount = 0;
        $skippedCount = 0;

        try {
            DB::transaction(function () use ($request, $currentSession, $studentIds, &$promotedCount, &$skippedCount) {
                foreach ($studentIds as $studentId) {

                    // Check if already promoted in this session
                    $currentEnrollment = StudentSession::where('student_id', $studentId)
                        ->where('academic_session_id', $currentSession->id)
                        ->first();

                    if (!$currentEnrollment || $currentEnrollment->status === 'promoted') {
                        $skippedCount++;
                        continue;
                    }

                    // Step 1: Mark current session as 'promoted'
                    $currentEnrollment->update(['status' => 'promoted']);

                    // Step 2: Create new enrollment in the target session
                    StudentSession::updateOrCreate(
                        [
                            'student_id'          => $studentId,
                            'academic_session_id' => $request->promote_to_session_id,
                        ],
                        [
                            'school_class_id' => $request->promote_to_class_id,
                            'section_id'      => $request->promote_to_section_id,
                            'status'          => 'active',
                        ]
                    );

                    $promotedCount++;
                }
            });

            $message = "<strong>{$promotedCount}</strong> student(s) promoted to <strong>{$targetSession->name} → {$targetClass->name}</strong>.";
            if ($skippedCount > 0) {
                $message .= " ({$skippedCount} already promoted — skipped.)";
            }

            return redirect()->route('school.promote-students.index', [
                'class_id' => $request->input('from_class_id', request('class_id')),
                'section_id' => $request->input('from_section_id', request('section_id')),
            ])->with('success', $message);

        } catch (\Throwable $e) {
            /** @var \App\Models\User $authUser */
            $authUser = auth()->user();
            Log::error('Student promotion failed', [
                'error'       => $e->getMessage(),
                'school_id'   => $authUser->school_id,
                'student_ids' => $studentIds,
            ]);

            return redirect()->back()
                ->with('error', 'Promotion failed due to a system error. No changes were saved. Please try again or contact support.');
        }
    }
}


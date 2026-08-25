<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Classwork;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClassworkController extends Controller
{
    /**
     * Get classwork entries for the student's current class/section.
     * Accessible by Parents and Students via mobile app.
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();

        // Standard student resolution pattern
        $student = null;
        if ($user->user_type === 'student' || $user->hasRole('student')) {
            $student = $user->student;
        } elseif (($user->user_type === 'parent' || $user->hasRole('parent')) && $request->filled('student_id')) {
            $student = \App\Models\Student::where('id', $request->student_id)
                ->where(function ($query) use ($user) {
                    $query->where('guardian_email', $user->email)
                          ->orWhere('parent_email', $user->email)
                          ->orWhere('student_email', $user->email);
                })
                ->where('school_id', $user->school_id)
                ->first();
        }

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Student not found or not accessible.'
            ], 404);
        }

        // Get student's current active session data
        $currentSession = \App\Models\AcademicSession::where('is_current', true)
            ->where('school_id', $user->school_id)
            ->first();

        if (!$currentSession) {
            return response()->json(['success' => false, 'message' => 'No active academic session found.'], 400);
        }

        $studentSession = $student->sessions()
            ->where('academic_session_id', $currentSession->id)
            ->first();

        if (!$studentSession) {
            return response()->json(['success' => false, 'message' => 'Student is not enrolled in the current session.'], 400);
        }

        // Query classworks
        $query = Classwork::with(['subject:id,name', 'staff.user:id,name'])
            ->where('school_id', $user->school_id)
            ->where('school_class_id', $studentSession->school_class_id)
            ->where('section_id', $studentSession->section_id)
            ->orderBy('date', 'desc');

        // Optional filtering by date or subject for the mobile app UI
        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }
        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        $classworks = $query->paginate(20);

        // Format the response for mobile
        $classworks->getCollection()->transform(function ($cw) {
            $attachmentsUrl = [];
            if (is_array($cw->attachments)) {
                foreach ($cw->attachments as $path) {
                    // Resolve through the Media seam, not a hardcoded /storage/
                    // URL: keeps public files working AND emits a signed link if
                    // classwork attachments are ever moved to a private prefix.
                    $url = \App\Support\Media::url($path);
                    if ($url) {
                        $attachmentsUrl[] = $url;
                    }
                }
            }

            return [
                'id' => $cw->id,
                'type' => $cw->type,
                'date' => $cw->date->format('Y-m-d'),
                'topic' => $cw->topic,
                'content' => $cw->content,
                'attachments' => $attachmentsUrl,
                'subject_id' => $cw->subject_id,
                'subject' => $cw->subject->name ?? null,
                'teacher' => $cw->staff->user->name ?? null,
                'created_at' => $cw->created_at->toISOString(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $classworks
        ]);
    }
}

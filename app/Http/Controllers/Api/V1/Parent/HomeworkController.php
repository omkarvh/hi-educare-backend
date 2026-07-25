<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use App\Models\Student;
use App\Models\HomeworkSubmission;
use Illuminate\Http\Request;
use App\Http\Resources\HomeworkResource;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class HomeworkController extends Controller
{
    /**
     * Get a list of homework for the student.
     */
    public function index(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $studentId = $request->input('student_id');

        if (!$this->verifyStudentAccess($request, $studentId)) {
            return response()->json(['message' => 'Unauthorized access to student records.'], 403);
        }

        $student = Student::with('currentSession')->findOrFail($studentId);

        // No enrollment for the active session (e.g. just after a year switch,
        // before promotion) → no class context, so return an empty list safely.
        if (! $student->currentSession) {
            return HomeworkResource::collection(collect());
        }

        // Section ids persist across years — window on due_date so previous
        // sessions' homework for the same section never shows.
        $homework = Homework::where('section_id', $student->currentSession->section_id)
            ->when(optional($student->currentSession->academicSession)->dateWindow(), fn ($q, $window) => $q->whereBetween('due_date', $window))
            ->with('subject', 'staff.user')
            ->latest('created_at')
            ->paginate(15);

        return HomeworkResource::collection($homework);
    }

    /**
     * Allow a student to submit their homework.
     */
    public function submit(Request $request, Homework $homework)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'submission_file' => 'required|file|mimes:pdf,doc,docx,jpg,png,zip|max:10240', // 10MB max
            'description' => 'nullable|string|max:1000',
        ]);

        $studentId = $request->input('student_id');

        if (!$this->verifyStudentAccess($request, $studentId)) {
            return response()->json(['message' => 'Unauthorized access to student records.'], 403);
        }

        $student = Student::with('currentSession')->findOrFail($studentId);
        if (!$student->currentSession || $homework->section_id !== $student->currentSession->section_id) {
            return response()->json(['message' => 'This homework does not belong to the student\'s current class.'], 403);
        }

        // Prevent re-submission
        if (HomeworkSubmission::where('homework_id', $homework->id)->where('student_id', $studentId)->exists()) {
            return response()->json(['message' => 'You have already submitted this homework.'], 409); // 409 Conflict
        }

        $filePath = null;
        try {
            DB::beginTransaction();

            $filePath = $request->file('submission_file')->store("homework_submissions/{$studentId}", \App\Support\Media::diskFor('homework_submissions'));

            HomeworkSubmission::create([
                'homework_id' => $homework->id,
                'student_id' => $studentId,
                'file_path' => $filePath,
                'description' => $request->description,
                'submitted_at' => now(),
            ]);

            DB::commit();

            return response()->json(['message' => 'Homework submitted successfully!'], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            if ($filePath) {
                \App\Support\Media::delete($filePath);
            }
            throw $e;
        }
    }

    private function verifyStudentAccess(Request $request, $studentId)
    {
        $user = $request->user();

        $studentExists = Student::where('id', $studentId)
            ->where(function ($query) use ($user) {
                $query->where('guardian_email', $user->email)
                      ->orWhere('parent_email', $user->email)
                      ->orWhere('student_email', $user->email);
            })
            ->where('school_id', $user->school_id)
            ->exists();

        if (!$studentExists && $user->user_type === 'student') {
            $studentExists = Student::where('id', $studentId)->where('user_id', $user->id)->exists();
        }

        return $studentExists;
    }
}
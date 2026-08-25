<?php

namespace App\Http\Controllers\School\Student;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentBehaviorRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

// Import the Notification
use App\Notifications\BehaviourIncidentAssignedNotification;

class StudentBehaviorController extends Controller
{
    public function index(Request $request)
    {
        // E2 FIX: Filter by current academic session instead of loading ALL records
        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();

        $query = StudentBehaviorRecord::with('student.currentSession.section', 'staff')
            ->latest('record_date');

        if ($currentSession) {
            $query->where('academic_session_id', $currentSession->id);
        }

        $records = $query->paginate(25);

        return view('school.student.behavior.index', compact('records'));
    }

    public function create()
    {
        $classes = SchoolClass::orderedByLevel()->get();
        $staffs = Staff::with('user')->get();
        return view('school.student.behavior.create', compact('classes', 'staffs'));
    }

    public function store(Request $request)
    {
        $schoolId  = auth()->user()->school_id;
        $validated = $request->validate([
            'student_id'   => ['required', Rule::exists('students', 'id')->where('school_id', $schoolId)],
            'staff_id'     => ['required', Rule::exists('staff', 'id')->where('school_id', $schoolId)],
            'type'         => 'required|in:positive,negative',
            'title'        => 'required|string|max:255',
            'description'  => 'required|string',
            'action_taken' => 'nullable|string',
            'record_date'  => 'required|date',
        ]);

        $student = Student::with(['currentSession', 'parent.user', 'user', 'school'])->findOrFail($validated['student_id']);

        // Stamp with the student's enrolled session, falling back to the school's
        // current session if the student isn't enrolled yet (null-safe).
        $validated['academic_session_id'] = $student->currentSessionId()
            ?? app(\App\Services\Academic\AcademicYearService::class)->current($student->school_id)->id;

        // 1. Create the Record
        $record = StudentBehaviorRecord::create($validated);

        // Manually hydrate the relationship to ensure the notification has access to school/student info immediately
        $record->setRelation('student', $student);
        $record->setRelation('school', $student->school);
        $record->setRelation('staff', Staff::find($validated['staff_id']));

        // 2. Trigger Notifications

        // Notify Parent (Guardian)
        if ($student->parent && $student->parent->user) {
            $student->parent->user->notify(new BehaviourIncidentAssignedNotification($record));
        }

        // Notify Student (if they have a login account)
        if ($student->user) {
            $student->user->notify(new BehaviourIncidentAssignedNotification($record));
        }

        return redirect()->route('school.student-behavior.index')->with('success', 'Behavior record added and notification sent.');
    }

    public function edit(StudentBehaviorRecord $studentBehavior)
    {
        $record = $studentBehavior;
        $staffs = Staff::with('user')->get();
        // For the edit form, we don't need all classes, just the student's info
        $record->load('student.currentSession.schoolClass', 'student.currentSession.section');
        return view('school.student.behavior.edit', compact('record', 'staffs'));
    }

    public function update(Request $request, StudentBehaviorRecord $studentBehavior)
    {
        $validated = $request->validate([
            'staff_id' => 'required|exists:staff,id',
            'type' => 'required|in:positive,negative',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'action_taken' => 'nullable|string',
            'record_date' => 'required|date',
        ]);

        $studentBehavior->update($validated);

        return redirect()->route('school.student-behavior.index')->with('success', 'Behavior record updated successfully.');
    }

    public function destroy(StudentBehaviorRecord $studentBehavior)
    {
        // E1 FIX: School scoping check
        $studentBehavior->load('student');
        if (!$studentBehavior->student || $studentBehavior->student->school_id !== auth()->user()->school_id) {
            abort(404);
        }

        try {
            $studentBehavior->delete();
            return back()->with('success', 'Behavior record deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Failed to delete behavior record ID ' . $studentBehavior->id . ': ' . $e->getMessage());
            return back()->with('error', 'Failed to delete the behavior record.');
        }
    }
}

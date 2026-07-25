<?php

namespace App\Http\Controllers\School\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;

class DisableStudentController extends Controller
{
    /**
     * Display a listing of all non-active students.
     */
    public function index()
    {
        // S3 FIX: Scope disabled students to the current school
        $disabledStudents = Student::where('school_id', auth()->user()->school_id)
            ->where('status', '!=', 'active')
            ->latest()
            ->get();
        return view('school.student.disabled.index', compact('disabledStudents'));
    }

    /**
     * Update the status of a specific student (disable or re-enable).
     */
    public function updateStatus(Request $request, Student $student)
    {
        // S3 FIX: Ensure student belongs to current user's school
        if ($student->school_id !== auth()->user()->school_id) {
            abort(404);
        }

        $request->validate([
            'status' => 'required|string|in:active,inactive,left',
            'reason_for_leaving' => 'nullable|string',
        ]);

        $student->update([
            'status' => $request->status,
            'reason_for_leaving' => $request->reason_for_leaving,
        ]);

        $message = $request->status === 'active' ? 'Student has been re-enabled.' : 'Student has been disabled.';
        return redirect()->back()->with('success', $message);
    }
}
<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use App\Http\Resources\StudentProfileResource; // Re-using the detailed resource

class ProfileController extends Controller
{
    /**
     * Display a detailed profile of the selected student.
     */
    public function show(Request $request)
    {
        $request->validate(['student_id' => 'required|exists:students,id']);
        $studentId = $request->input('student_id');
        $user = $request->user();

        // Security Check: You can enhance this to ensure the student belongs to the parent
        $student = Student::where('id', $studentId)->where('school_id', $user->school_id)->firstOrFail();

        // Load all necessary data efficiently
        $student->load([
            'currentSession.schoolClass',
            'currentSession.section',
            'category',
            'studentHouse',
            'school',
        ])->loadSum('studentFees as total_assigned_fees', 'total_amount')
          ->loadSum('studentFees as total_paid_fees', 'paid_amount')
          ->loadSum('studentFees as total_due_fees', 'due_amount');

        return new StudentProfileResource($student);
    }
}
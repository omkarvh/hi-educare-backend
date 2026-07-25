<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\Homework;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['student_id' => 'required|integer']);

        $user = $request->user();
        $studentId = $request->input('student_id');

        // Security Check: Ensure the requested student belongs to the logged-in user
        $student = Student::where('id', $studentId)->where('school_id', $user->school_id)->firstOrFail();

        // Fetch dashboard data for this specific student
        $attendanceToday = StudentAttendance::where('student_id', $student->id)
            ->whereDate('attendance_date', Carbon::today())
            ->first();

        $totalDueFees = $student->studentFees()->sum('due_amount');

        $recentHomework = Homework::where('section_id', $student->currentSession->section_id)
            ->where('due_date', '>=', Carbon::today())
            ->orderBy('due_date', 'asc')
            ->limit(3)
            ->get(['id', 'title', 'due_date']);

        return response()->json([
            'data' => [
                'attendance_today' => $attendanceToday ? $attendanceToday->status : 'Not Marked',
                'total_due_fees' => (float) $totalDueFees,
                'currency_symbol' => $student->school->currency_symbol,
                'recent_homework' => $recentHomework,
            ]
        ]);
    }
}
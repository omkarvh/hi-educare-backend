<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Student;
use App\Models\StudentAttendance;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'month' => 'required|integer|between:1,12',
            'year' => 'required|integer',
        ]);

        $studentId = $request->input('student_id');
        $month = $request->input('month');
        $year = $request->input('year');
        $user = $request->user();
        $schoolId = $user->school_id;

        // Security check: Ensure the requested student belongs to the parent
        $studentExists = Student::where('id', $studentId)
            ->where(function ($query) use ($user) {
                $query->where('guardian_email', $user->email)
                      ->orWhere('parent_email', $user->email)
                      ->orWhere('student_email', $user->email);
            })
            ->where('school_id', $user->school_id)
            ->exists();

        // If the user is a student themselves, check that too
        if (!$studentExists && $user->user_type === 'student') {
            $studentExists = Student::where('id', $studentId)->where('user_id', $user->id)->exists();
        }

        if (!$studentExists) {
            return response()->json(['message' => 'Unauthorized access to student records.'], 403);
        }

        // Get all attendance records for the month
        $attendances = StudentAttendance::where('student_id', $studentId)
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month)
            ->get();

        // Key records by day for calendar generation
        $attendancesByKey = $attendances->keyBy(fn ($item) => Carbon::parse($item->attendance_date)->format('j'));

        // Get all holidays for the month
        $holidays = Event::where('school_id', $schoolId)
            ->where('type', 'holiday')
            ->where(function ($query) use ($month, $year) {
                $query->where(fn($q) => $q->whereYear('start_date', $year)->whereMonth('start_date', $month))
                      ->orWhere(fn($q) => $q->whereYear('end_date', $year)->whereMonth('end_date', $month));
            })
            ->get();
            
        $holidayDates = [];
        foreach ($holidays as $holiday) {
            $period = CarbonPeriod::create($holiday->start_date, $holiday->end_date);
            foreach ($period as $date) {
                if ($date->month == $month) { // Only count holidays within the current month
                    $holidayDates[] = $date->format('j');
                }
            }
        }
        $holidayDates = array_unique($holidayDates);

        // Prepare the daily status response
        $daysInMonth = Carbon::create($year, $month)->daysInMonth;
        $dailyStatus = [];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            if (isset($attendancesByKey[$day])) {
                $record = $attendancesByKey[$day];
                $dailyStatus[$day] = [
                    'status' => $record->status,
                    'punch_in' => $record->punch_in_time ? $record->punch_in_time->format('h:i A') : null,
                    'punch_out' => $record->punch_out_time ? $record->punch_out_time->format('h:i A') : null,
                    'method' => $record->method ?? 'Manual',
                ];
            } elseif (in_array($day, $holidayDates)) {
                $dailyStatus[$day] = ['status' => 'Holiday'];
            } else {
                $dailyStatus[$day] = ['status' => 'N/A'];
            }
        }

        // --- 3. CALCULATE SUMMARY FROM DAILY DATA (SINGLE SOURCE OF TRUTH) ---
        $summary = ['present' => 0, 'absent' => 0, 'late' => 0, 'half_day' => 0, 'holiday' => 0];
        foreach ($dailyStatus as $dayInfo) {
            $status = str_replace(' ', '_', strtolower($dayInfo['status']));
            if (isset($summary[$status])) {
                $summary[$status]++;
            }
        }
        
        $overallStats = $this->calculateOverallPercentage($studentId);

        $responsePayload = [
            'days' => $dailyStatus,
            'summary' => $summary,
            'overall_percentage' => $overallStats['percentage'],
            'overall_present_days' => $overallStats['present_days'],
            'overall_total_days' => $overallStats['total_working_days'],
        ];

        return response()->json(['data' => $responsePayload]);
    }

    private function calculateOverallPercentage($studentId)
    {
        $allAttendances = StudentAttendance::where('student_id', $studentId)->get();
        $totalWorkingDays = $allAttendances->count();
        
        if ($totalWorkingDays === 0) {
            return [
                'percentage' => 0,
                'present_days' => 0,
                'total_working_days' => 0
            ];
        }

        $presentDays = 0;
        foreach ($allAttendances as $att) {
            $status = str_replace('_', ' ', strtolower($att->status));
            if ($status === 'present' || $status === 'late') {
                $presentDays += 1;
            } elseif ($status === 'half day') {
                $presentDays += 0.5;
            }
        }
        
        return [
            'percentage' => round(($presentDays / $totalWorkingDays) * 100, 1),
            'present_days' => $presentDays,
            'total_working_days' => $totalWorkingDays
        ];
    }
}
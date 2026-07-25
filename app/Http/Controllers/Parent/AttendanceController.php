<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Student;
use App\Models\StudentAttendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        // 1. Get the student and the date to display
        $studentId = Session::get('active_student_id');
        $student = Student::findOrFail($studentId);
        $month = $request->input('month', date('m'));
        $year = $request->input('year', date('Y'));
        $date = Carbon::createFromDate($year, $month, 1);
        $startOfMonth = $date->copy()->startOfMonth();
        $endOfMonth = $date->copy()->endOfMonth();

        // 2. Fetch all attendance records for the month
        $attendances = StudentAttendance::where('student_id', $studentId)
            ->whereBetween('attendance_date', [$startOfMonth, $endOfMonth])
            ->get();

        // 3. Fetch all holiday events that OVERLAP with the current month for accuracy
        $holidays = Event::where('type', 'holiday')
            ->where('school_id', $student->school_id)
            ->where(function ($query) use ($startOfMonth, $endOfMonth) {
                $query->where('start_date', '<=', $endOfMonth)
                      ->where('end_date', '>=', $startOfMonth);
            })
            ->get();
        
        // 4. Create a lookup array of all individual holiday dates
        $holidayDates = [];
        foreach ($holidays as $holiday) {
            $period = CarbonPeriod::create($holiday->start_date, $holiday->end_date);
            foreach ($period as $holidayDate) {
                $holidayDates[] = $holidayDate->format('Y-m-d');
            }
        }
        
        // --- THE FIX IS HERE: SIMPLIFIED AND CORRECTED SUMMARY CALCULATION ---
        $summary = [
            'present' => $attendances->where('status', 'Present')->count(),
            'absent' => $attendances->where('status', 'Absent')->count(),
            'late' => $attendances->where('status', 'Late')->count(),
            'half_day' => $attendances->where('status', 'Half Day')->count(),
            'holidays' => 0,
        ];
        
        // Count how many of the holiday dates fall within the currently viewed month
        $monthHolidays = 0;
        $periodForMonth = CarbonPeriod::create($startOfMonth, $endOfMonth);
        foreach ($periodForMonth as $day) {
            if (in_array($day->format('Y-m-d'), $holidayDates)) {
                $monthHolidays++;
            }
        }
        $summary['holidays'] = $monthHolidays;
        // --- END OF FIX ---

        // 6. Prepare data for rendering the calendar grid
        $daysInMonth = $date->daysInMonth;
        $startOfMonthDayOfWeek = $startOfMonth->dayOfWeek;
        $prevMonth = $date->copy()->subMonth();
        $nextMonth = $date->copy()->addMonth();
        $attendancesByKey = $attendances->keyBy(fn ($item) => Carbon::parse($item->attendance_date)->format('j'));
        
        // 7. Return the view with all necessary data
        return view('parent.attendance.index', compact(
            'student',
            'attendancesByKey',
            'date',
            'daysInMonth',
            'startOfMonthDayOfWeek', // Renamed for clarity
            'prevMonth',
            'nextMonth',
            'holidayDates',
            'summary'
        ));
    }
}
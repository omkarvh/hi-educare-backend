<?php

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Event;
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
        $schoolId = $request->user()->school_id;

        // Get all attendance records for the month
        $attendances = StudentAttendance::where('student_id', $studentId)
            ->whereYear('attendance_date', $year)
            ->whereMonth('attendance_date', $month)
            ->get()
            ->keyBy(fn ($item) => Carbon::parse($item->attendance_date)->format('j')); // Key by day of month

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
                $holidayDates[] = $date->format('j'); // Get day of month
            }
        }
        $holidayDates = array_unique($holidayDates);

        // Prepare the final response
        $daysInMonth = Carbon::create($year, $month)->daysInMonth;
        $response = [];

        for ($day = 1; $day <= $daysInMonth; $day++) {
            if (isset($attendances[$day])) {
                $response[$day] = $attendances[$day]->status;
            } elseif (in_array($day, $holidayDates)) {
                $response[$day] = 'Holiday';
            } else {
                $response[$day] = 'N/A'; // Not marked yet
            }
        }

        return response()->json(['data' => $response]);
    }
}
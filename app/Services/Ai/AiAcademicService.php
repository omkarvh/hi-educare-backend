<?php

namespace App\Services\Ai;

use App\Models\School;
use App\Models\StudentAttendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AiAcademicService
{
    /**
     * Get Attendance Trends for the last 30 days.
     */
    public function getAttendanceTrends(School $school): array
    {
        $startDate = now()->subDays(30);
        $endDate = now();

        $dailyStats = StudentAttendance::where('school_id', $school->id)
            ->whereBetween('attendance_date', [$startDate, $endDate])
            ->select('attendance_date', DB::raw('count(*) as total'), DB::raw("SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present"))
            ->groupBy('attendance_date')
            ->orderBy('attendance_date')
            ->get()
            ->map(fn($stat) => [
                'date' => Carbon::parse($stat->attendance_date)->format('d M'),
                'percentage' => $stat->total > 0 ? round(($stat->present / $stat->total) * 100, 1) : 0
            ])->toArray();

        // Deeply absent students (Absent for more than 3 days in last 7 days)
        $recentStartDate = now()->subDays(7);
        $absenteeIds = StudentAttendance::where('school_id', $school->id)
            ->whereBetween('attendance_date', [$recentStartDate, $endDate])
            ->where('status', 'Absent')
            ->select('student_id', DB::raw('count(*) as days_absent'))
            ->groupBy('student_id')
            ->having('days_absent', '>=', 3)
            ->limit(10)
            ->pluck('student_id');
            
        $deeplyAbsentStudents = \App\Models\Student::whereIn('id', $absenteeIds)
            ->get()
            ->map(fn($s) => $s->first_name . ' ' . $s->last_name)
            ->toArray();

        return [
            'trend_period' => 'Last 30 Days',
            'daily_attendance_trends' => $dailyStats,
            'chronic_absentees_sample' => $deeplyAbsentStudents
        ];
    }
}

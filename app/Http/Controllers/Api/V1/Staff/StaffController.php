<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\StaffAttendance;
use Carbon\Carbon;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    /**
     * Display a listing of all staff with actionable metrics.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Staff::query()->where('school_id', $user->school_id);

        if ($request->has('search')) {
            $searchTerm = $request->input('search');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('staff_id_card', 'like', "%{$searchTerm}%")
                    ->orWhere('designation', 'like', "%{$searchTerm}%")
                    ->orWhere('department', 'like', "%{$searchTerm}%")
                    ->orWhereHas('user', function ($qu) use ($searchTerm) {
                        $qu->where('name', 'like', "%{$searchTerm}%");
                    });
            });
        }

        $staffList = $query->with(['user', 'salary'])->latest()->paginate(20);

        $staffList->getCollection()->transform(function ($staff) {
            // Calculate today's attendance status
            $attendanceToday = StaffAttendance::where('staff_id', $staff->id)
                ->whereDate('attendance_date', Carbon::today())
                ->first();

            // Calculate monthly attendance percentage
            $monthStart = Carbon::now()->startOfMonth();
            $totalDaysSoFar = StaffAttendance::where('staff_id', $staff->id)
                ->whereDate('attendance_date', '>=', $monthStart)
                ->whereDate('attendance_date', '<=', Carbon::today())
                ->count();

            $presentDays = StaffAttendance::where('staff_id', $staff->id)
                ->whereDate('attendance_date', '>=', $monthStart)
                ->whereDate('attendance_date', '<=', Carbon::today())
                ->where('status', 'Present')
                ->count();

            $attendanceRate = $totalDaysSoFar > 0 ? round(($presentDays / $totalDaysSoFar) * 100) : 100;

            return [
                'id' => $staff->id,
                'name' => $staff->user->name ?? 'Unknown',
                'email' => $staff->user->email ?? '',
                'phone' => $staff->phone,
                'designation' => $staff->designation,
                'department' => $staff->department,
                'staff_id' => $staff->staff_id_card,
                'photo_url' => $staff->photo_url,
                'basic_salary' => (float) ($staff->salary->basic_salary ?? 0),
                'attendance_today' => $attendanceToday->status ?? 'Not Marked',
                'monthly_attendance_rate' => $attendanceRate,
            ];
        });

        return response()->json($staffList);
    }

    public function show(Request $request, Staff $staff)
    {
        $staff->load(['user', 'salary']);

        // Calculate today's attendance status
        $attendanceToday = StaffAttendance::where('staff_id', $staff->id)
            ->whereDate('attendance_date', \Carbon\Carbon::today())
            ->first();

        // Calculate monthly attendance percentage
        $monthStart = \Carbon\Carbon::now()->startOfMonth();
        $totalDaysSoFar = StaffAttendance::where('staff_id', $staff->id)
            ->whereDate('attendance_date', '>=', $monthStart)
            ->whereDate('attendance_date', '<=', \Carbon\Carbon::today())
            ->count();

        $presentDays = StaffAttendance::where('staff_id', $staff->id)
            ->whereDate('attendance_date', '>=', $monthStart)
            ->whereDate('attendance_date', '<=', \Carbon\Carbon::today())
            ->where('status', 'Present')
            ->count();

        $attendanceRate = $totalDaysSoFar > 0 ? round(($presentDays / $totalDaysSoFar) * 100) : 100;

        // Calculate Workload (Count of assigned sections/subjects)
        $workload = $staff->sectionSubjects()->count();

        // Calculate Financials from StaffSalary
        $allowances = 0;
        $deductions = 0;
        if ($staff->salary) {
            if (is_array($staff->salary->earnings)) {
                $allowances = array_sum($staff->salary->earnings);
            }
            if (is_array($staff->salary->deductions)) {
                $deductions = array_sum($staff->salary->deductions);
            }
        }

        return response()->json([
            'id' => $staff->id,
            'name' => $staff->user->name ?? 'Unknown',
            'email' => $staff->user->email ?? '',
            'phone' => $staff->phone,
            'designation' => $staff->designation,
            'department' => $staff->department,
            'staff_id' => $staff->staff_id_card,
            'photo_url' => $staff->photo_url,
            'joining_date' => $staff->date_of_joining ? $staff->date_of_joining->format('d M, Y') : 'N/A',
            'qualification' => $staff->qualification,
            'experience' => $staff->work_experience,
            'basic_salary' => (float) ($staff->salary->basic_salary ?? 0),
            'allowances' => (float) $allowances,
            'deductions' => (float) $deductions,
            'net_salary' => (float) (($staff->salary->basic_salary ?? 0) + $allowances - $deductions),
            'attendance_today' => $attendanceToday->status ?? 'Not Marked',
            'monthly_attendance_rate' => $attendanceRate,
            'workload' => $workload,
        ]);
    }
}

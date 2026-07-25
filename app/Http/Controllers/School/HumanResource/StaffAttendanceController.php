<?php

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\Department;
use App\Models\Designation;
use App\Services\WorkingDayCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class StaffAttendanceController extends Controller
{
    private WorkingDayCalculator $workingDayCalculator;

    public function __construct(WorkingDayCalculator $workingDayCalculator)
    {
        $this->workingDayCalculator = $workingDayCalculator;
    }

    public function index(Request $request)
    {
        $view = $request->input('view', 'daily'); // daily, monthly, member, hourly
        $date = $request->input('date', now()->format('Y-m-d'));
        $month = $request->input('month', now()->format('Y-m'));
        $departmentName = $request->input('department');
        $designationName = $request->input('designation');
        $staffId = $request->input('staff_id');

        $query = Staff::with('user');

        if ($departmentName) {
            $query->where('department', $departmentName);
        }
        if ($designationName) {
            $query->where('designation', $designationName);
        }

        $staffMembers = $query->get();
        $departments = Department::all();
        $designations = Designation::all();

        $startOfMonth = \Carbon\Carbon::parse($month . '-01')->startOfMonth();
        $endOfMonth = \Carbon\Carbon::parse($month . '-01')->endOfMonth();
        $daysInMonth = $startOfMonth->daysInMonth;

        $attendances = collect();
        $memberStats = null;
        $selectedStaff = null;

        if ($view == 'daily') {
            $attendances = StaffAttendance::where('school_id', auth()->user()->school_id)
                ->whereDate('attendance_date', $date)
                ->get()
                ->keyBy('staff_id');
        } elseif ($view == 'member' && $staffId) {
            $memberAttendances = StaffAttendance::where('school_id', auth()->user()->school_id)
                ->where('staff_id', $staffId)
                ->whereBetween('attendance_date', [$startOfMonth, $endOfMonth])
                ->orderBy('attendance_date', 'desc')
                ->get();
            
            $attendances = $memberAttendances;
            
            // Calculate working-day breakdown for accurate stats
            $school = School::withoutGlobalScopes()->findOrFail(Auth::user()->school_id);
            $workingDayBreakdown = $this->workingDayCalculator->calculate($school, $startOfMonth, $endOfMonth);

            // Calculate Stats for Member View
            $memberStats = [
                'working_days' => $workingDayBreakdown['working_days'],
                'present' => $memberAttendances->filter(fn($a) => 
                    strcasecmp($a->status, 'Present') === 0 || ($a->punch_in_time && !$a->status)
                )->count(),
                'absent' => $memberAttendances->filter(fn($a) => strcasecmp($a->status, 'Absent') === 0)->count(),
                'late' => $memberAttendances->filter(fn($a) => strcasecmp($a->status, 'Late') === 0)->count(),
                'half_day' => $memberAttendances->filter(fn($a) => strcasecmp($a->status, 'Half Day') === 0)->count(),
                'holidays' => $workingDayBreakdown['holidays'],
                'weekly_offs' => $workingDayBreakdown['weekly_offs'],
            ];
            $selectedStaff = Staff::with('user')->find($staffId);
        } else {
            // monthly or hourly view
            $attendances = StaffAttendance::where('school_id', auth()->user()->school_id)
                ->whereBetween('attendance_date', [$startOfMonth, $endOfMonth])
                ->get()
                ->groupBy('staff_id');
        }

        return view('school.human-resource.attendance.index', compact(
            'staffMembers', 'departments', 'designations', 'view', 'date', 'month', 
            'attendances', 'daysInMonth', 'memberStats', 'staffId', 'selectedStaff'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'selected_staff' => 'required|array',
            'attendances' => 'required|array',
        ]);

        $selectedIds = $request->selected_staff;
        $attendances = $request->attendances;
        $count = 0;

        foreach ($selectedIds as $staffId) {
            if (!isset($attendances[$staffId])) continue;

            $status = $attendances[$staffId];

            // Safety check: Don't bulk-override records that have app-punches and are not marked for override
            $existing = StaffAttendance::where('staff_id', $staffId)
                ->where('attendance_date', $request->date)
                ->first();

            if ($existing && $existing->punch_in_time && !$existing->is_overridden) {
                continue; // Skip app-pushed records for safe bulk marking
            }

            StaffAttendance::updateOrCreate(
                ['staff_id' => $staffId, 'attendance_date' => $request->date],
                ['status' => $status, 'method' => 'manual']
            );
            $count++;
        }

        return redirect()->back()->with('success', "Attendance saved successfully for $count staff members on " . $request->date);
    }

    /**
     * Detailed Attendance Update (Modal)
     */
    public function updateDetail(Request $request)
    {
        $request->validate([
            'staff_id' => 'required|exists:staff,id',
            'attendance_date' => 'required|date',
            'status' => 'required|string|in:Present,Absent,Late,Half Day',
            'punch_in_time' => 'nullable|date_format:H:i',
            'punch_out_time' => 'nullable|date_format:H:i',
            'remarks' => 'nullable|string|max:255',
            'is_overridden' => 'boolean',
        ]);

        $data = [
            'status' => $request->status,
            'remarks' => $request->remarks,
            'is_overridden' => $request->has('is_overridden'),
            'method' => 'manual',
        ];

        if ($request->punch_in_time) {
            $data['punch_in_time'] = $request->attendance_date . ' ' . $request->punch_in_time . ':00';
        }
        if ($request->punch_out_time) {
            $data['punch_out_time'] = $request->attendance_date . ' ' . $request->punch_out_time . ':00';
        }

        StaffAttendance::updateOrCreate(
            [
                'staff_id' => $request->staff_id,
                'attendance_date' => $request->attendance_date,
            ],
            $data
        );

        return redirect()->back()->with('success', 'Detailed attendance updated successfully.');
    }

    /**
     * Clear / reset attendance for a staff member on a given date.
     * Deletes the record so the day returns to the "not marked" state.
     * This removes any record (including app-pushed punches) once confirmed.
     */
    public function clear(Request $request)
    {
        $request->validate([
            'staff_id' => 'required|exists:staff,id',
            'attendance_date' => 'required|date',
        ]);

        $deleted = StaffAttendance::where('school_id', auth()->user()->school_id)
            ->where('staff_id', $request->staff_id)
            ->whereDate('attendance_date', $request->attendance_date)
            ->delete();

        if ($deleted) {
            return redirect()->back()->with('success', 'Attendance cleared. The day is now unmarked.');
        }

        return redirect()->back()->with('error', 'No attendance record found for that day.');
    }
}
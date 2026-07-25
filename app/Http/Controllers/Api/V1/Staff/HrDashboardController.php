<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Designation;
use App\Models\LeaveRequest;
use App\Models\PayrollItem;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\StaffLoan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class HrDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $schoolId = $user->school_id;

        if (!$schoolId) {
            return response()->json(['message' => 'School ID is required.'], 400);
        }

        $today = Carbon::today();

        // --- Primary stat cards ---
        $totalStaff = Staff::where('school_id', $schoolId)->count();

        $pendingLeaves = LeaveRequest::where('school_id', $schoolId)
            ->where('status', 'pending')
            ->count();

        // Staff on an approved leave that covers today
        $onLeaveToday = LeaveRequest::where('school_id', $schoolId)
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->distinct('staff_id')
            ->count('staff_id');

        $activeLoans = StaffLoan::where('school_id', $schoolId)
            ->where('status', 'active')
            ->count();

        // --- Today's attendance snapshot ---
        $attendanceToday = StaffAttendance::where('school_id', $schoolId)
            ->whereDate('attendance_date', $today)
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $presentToday = (int) ($attendanceToday['Present'] ?? 0) + (int) ($attendanceToday['Late'] ?? 0);
        $absentToday  = (int) ($attendanceToday['Absent'] ?? 0);

        // --- Staff by department (doughnut chart) ---
        $departmentBreakdownData = Staff::where('school_id', $schoolId)
            ->selectRaw("COALESCE(NULLIF(TRIM(department), ''), 'Unassigned') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->get();

        $departmentBreakdown = [];
        foreach ($departmentBreakdownData as $data) {
            $departmentBreakdown[] = [
                'label' => $data->label,
                'total' => $data->total
            ];
        }

        // --- Pending leave requests ---
        $pendingLeaveRequests = LeaveRequest::with(['staff.user', 'leaveType'])
            ->where('school_id', $schoolId)
            ->where('status', 'pending')
            ->latest()
            ->take(5)
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'name'  => $r->staff?->user?->name ?? 'Unknown',
                'type' => $r->leaveType?->name ?? 'Leave',
                'dates' => optional($r->start_date)->format('d M') . ' - ' . optional($r->end_date)->format('d M'),
                'time_ago' => $r->created_at->diffForHumans()
            ]);

        // --- Recent activity timeline ---
        $recentStaff = Staff::with('user')
            ->where('school_id', $schoolId)
            ->latest()
            ->take(5)
            ->get()
            ->map(fn ($s) => [
                'type'  => 'staff',
                'label' => 'New staff added',
                'name'  => $s->user?->name ?? 'Unnamed staff',
                'meta'  => $s->designation ?: ($s->department ?: 'Staff'),
                'at'    => $s->created_at->toIso8601String(),
                'time_ago' => $s->created_at->diffForHumans(),
            ]);

        $recentLeaves = LeaveRequest::with('staff.user')
            ->where('school_id', $schoolId)
            ->latest()
            ->take(5)
            ->get()
            ->map(fn ($r) => [
                'type'  => 'leave',
                'label' => 'Leave ' . $r->status,
                'name'  => $r->staff?->user?->name ?? 'Unknown',
                'meta'  => optional($r->start_date)->format('d M') . ' - ' . optional($r->end_date)->format('d M'),
                'status' => $r->status,
                'at'    => $r->created_at->toIso8601String(),
                'time_ago' => $r->created_at->diffForHumans(),
            ]);

        $recentLoans = StaffLoan::with('staff.user')
            ->where('school_id', $schoolId)
            ->latest()
            ->take(5)
            ->get()
            ->map(fn ($l) => [
                'type'  => 'loan',
                'label' => 'Loan ' . str_replace('_', ' ', $l->status),
                'name'  => $l->staff?->user?->name ?? 'Unknown',
                'meta'  => 'EMI ' . number_format((float) $l->monthly_emi, 0),
                'status' => $l->status,
                'at'    => $l->created_at->toIso8601String(),
                'time_ago' => $l->created_at->diffForHumans(),
            ]);

        $recentActivity = $recentStaff
            ->concat($recentLeaves)
            ->concat($recentLoans)
            ->sortByDesc('at')
            ->take(10)
            ->values()
            ->toArray();

        // --- Upcoming birthdays & work anniversaries ---
        [$upcomingBirthdays, $upcomingAnniversaries] = $this->upcomingEvents($today, 30, $schoolId);

        return response()->json([
            'data' => [
                'total_staff' => $totalStaff,
                'pending_leaves' => $pendingLeaves,
                'on_leave_today' => $onLeaveToday,
                'active_loans' => $activeLoans,
                'present_today' => $presentToday,
                'absent_today' => $absentToday,
                'department_breakdown' => $departmentBreakdown,
                'pending_leave_requests' => $pendingLeaveRequests,
                'recent_activity' => $recentActivity,
                'upcoming_birthdays' => $upcomingBirthdays,
                'upcoming_anniversaries' => $upcomingAnniversaries,
            ]
        ]);
    }

    private function upcomingEvents(Carbon $today, int $days, $schoolId): array
    {
        $end = $today->copy()->addDays($days);

        $staff = Staff::with('user')
            ->where('school_id', $schoolId)
            ->where(fn ($q) => $q->whereNotNull('date_of_birth')->orWhereNotNull('date_of_joining'))
            ->get(['id', 'user_id', 'date_of_birth', 'date_of_joining', 'designation', 'photo']);

        $nextOccurrence = function (?Carbon $date) use ($today): ?Carbon {
            if (!$date) {
                return null;
            }
            $next = Carbon::create($today->year, $date->month, $date->day);
            if ($next->lt($today)) {
                $next->addYear();
            }
            return $next;
        };

        $birthdays = collect();
        $anniversaries = collect();

        foreach ($staff as $s) {
            if ($s->date_of_birth) {
                $next = $nextOccurrence($s->date_of_birth);
                if ($next && $next->between($today, $end)) {
                    $birthdays->push([
                        'name' => $s->user?->name ?? 'Staff',
                        'meta' => $s->designation ?: 'Staff',
                        'date' => $next->format('Y-m-d'),
                        'formatted_date' => $next->format('d M'),
                    ]);
                }
            }

            if ($s->date_of_joining) {
                $next = $nextOccurrence($s->date_of_joining);
                if ($next && $next->between($today, $end)) {
                    $years = $today->year - $s->date_of_joining->year;
                    $anniversaries->push([
                        'name'  => $s->user?->name ?? 'Staff',
                        'meta'  => $years > 0 ? $years . ' yr' . ($years > 1 ? 's' : '') : 'Joined',
                        'date'  => $next->format('Y-m-d'),
                        'formatted_date' => $next->format('d M'),
                    ]);
                }
            }
        }

        return [
            $birthdays->sortBy('date')->take(5)->values()->toArray(),
            $anniversaries->sortBy('date')->take(5)->values()->toArray(),
        ];
    }
}

<?php

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Designation;
use App\Models\LeaveRequest;
use App\Models\PayrollItem;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\StaffLoan;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class HrDashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today();

        // --- Primary stat cards ---------------------------------------------
        $totalStaff       = Staff::count();
        $departmentsCount = Department::count();
        $designationCount = Designation::count();

        $pendingLeaves = LeaveRequest::where('status', 'pending')->count();

        // Staff on an approved leave that covers today.
        $onLeaveToday = LeaveRequest::where('status', 'approved')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->distinct('staff_id')
            ->count('staff_id');

        $activeLoans       = StaffLoan::where('status', 'active')->count();
        $loanOutstanding   = (float) StaffLoan::where('status', 'active')->sum('remaining_balance');

        // --- Today's attendance snapshot ------------------------------------
        $attendanceToday = StaffAttendance::whereDate('attendance_date', $today)
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $presentToday = (int) ($attendanceToday['Present'] ?? 0) + (int) ($attendanceToday['Late'] ?? 0);
        $absentToday  = (int) ($attendanceToday['Absent'] ?? 0);
        $halfDayToday = (int) ($attendanceToday['Half Day'] ?? 0);
        $markedToday  = (int) $attendanceToday->sum();

        // --- Payroll: unpaid payslips (scoped via Payroll, which is tenant-aware) ---
        $unpaidPayslips = PayrollItem::where('status', 'unpaid')
            ->whereHas('payroll')
            ->count();
        $unpaidPayrollAmount = (float) PayrollItem::where('status', 'unpaid')
            ->whereHas('payroll')
            ->sum('net_salary');

        // --- Staff by department (doughnut chart) ---------------------------
        $departmentBreakdown = Staff::selectRaw("COALESCE(NULLIF(TRIM(department), ''), 'Unassigned') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->get();

        // --- Pending leave requests table -----------------------------------
        $pendingLeaveRequests = LeaveRequest::with(['staff.user', 'leaveType'])
            ->where('status', 'pending')
            ->latest()
            ->take(8)
            ->get();

        // --- Upcoming birthdays & work anniversaries (next 30 days) ---------
        $windowDays = 30;
        [$upcomingBirthdays, $upcomingAnniversaries] = $this->upcomingEvents($today, $windowDays);

        // --- Recent activity timeline ---------------------------------------
        $recentStaff = Staff::with('user')->latest()->take(6)->get()
            ->map(fn ($s) => [
                'label' => 'New staff added',
                'name'  => $s->user?->name ?? 'Unnamed staff',
                'meta'  => $s->designation ?: ($s->department ?: 'Staff'),
                'icon'  => 'fas fa-user-plus text-success',
                'at'    => $s->created_at,
            ]);

        $recentLeaves = LeaveRequest::with('staff.user')->latest()->take(6)->get()
            ->map(fn ($r) => [
                'label' => 'Leave ' . $r->status,
                'name'  => $r->staff?->user?->name ?? 'Unknown',
                'meta'  => optional($r->start_date)->format('d M') . ' – ' . optional($r->end_date)->format('d M'),
                'icon'  => match ($r->status) {
                    'approved' => 'fas fa-check-circle text-success',
                    'rejected' => 'fas fa-times-circle text-danger',
                    default    => 'fas fa-hourglass-half text-warning',
                },
                'at'    => $r->created_at,
            ]);

        $recentLoans = StaffLoan::with('staff.user')->latest()->take(6)->get()
            ->map(fn ($l) => [
                'label' => 'Loan ' . str_replace('_', ' ', $l->status),
                'name'  => $l->staff?->user?->name ?? 'Unknown',
                'meta'  => 'EMI ' . number_format((float) $l->monthly_emi, 0),
                'icon'  => 'fas fa-hand-holding-usd text-indigo',
                'at'    => $l->created_at,
            ]);

        $recentActivity = $recentStaff
            ->concat($recentLeaves)
            ->concat($recentLoans)
            ->sortByDesc('at')
            ->take(10)
            ->values();

        return view('school.human-resource.dashboard', compact(
            'totalStaff',
            'departmentsCount',
            'designationCount',
            'pendingLeaves',
            'onLeaveToday',
            'activeLoans',
            'loanOutstanding',
            'presentToday',
            'absentToday',
            'halfDayToday',
            'markedToday',
            'unpaidPayslips',
            'unpaidPayrollAmount',
            'departmentBreakdown',
            'pendingLeaveRequests',
            'upcomingBirthdays',
            'upcomingAnniversaries',
            'recentActivity',
            'windowDays'
        ));
    }

    /**
     * In-app "Module Guide" — explains the full HR workflow for staff.
     */
    public function guide(): View
    {
        return view('school.human-resource.guide');
    }

    /**
     * Compute upcoming birthdays and work anniversaries within the next $days,
     * comparing only month/day so the year is irrelevant. Staff counts are small
     * per tenant, so this is done in PHP after a narrow column fetch.
     *
     * @return array{0: \Illuminate\Support\Collection, 1: \Illuminate\Support\Collection}
     */
    private function upcomingEvents(Carbon $today, int $days): array
    {
        $end = $today->copy()->addDays($days);

        $staff = Staff::with('user')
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
                        'date' => $next,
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
                        'date'  => $next,
                    ]);
                }
            }
        }

        return [
            $birthdays->sortBy('date')->take(8)->values(),
            $anniversaries->sortBy('date')->take(8)->values(),
        ];
    }
}

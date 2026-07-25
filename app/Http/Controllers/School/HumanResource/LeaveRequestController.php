<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\School;
use App\Services\LeaveBalanceService;
use App\Services\WorkingDayCalculator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveRequestController extends Controller
{
    private LeaveBalanceService $leaveBalanceService;
    private WorkingDayCalculator $workingDayCalculator;

    public function __construct(
        LeaveBalanceService $leaveBalanceService,
        WorkingDayCalculator $workingDayCalculator
    ) {
        $this->leaveBalanceService = $leaveBalanceService;
        $this->workingDayCalculator = $workingDayCalculator;
    }

    public function index()
    {
        $staff = Auth::user()->staff;

        // H4: Null safety — user without a staff profile cannot apply for leave
        if (!$staff) {
            return redirect()->route('school.dashboard')->with('error', 'No staff profile found for your account.');
        }

        $leaveRequests = LeaveRequest::where('staff_id', $staff->id)
            ->with('leaveType')
            ->latest()
            ->get();
            
        return view('school.human-resource.apply-leave.index', compact('leaveRequests'));
    }

    public function create()
    {
        $staff = Auth::user()->staff;

        if (!$staff) {
            return redirect()->route('school.dashboard')->with('error', 'No staff profile found for your account.');
        }

        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();
        if (!$currentSession) {
            return redirect()->route('school.dashboard')->with('error', 'No active academic session found for this school.');
        }

        // Fetch balances to show them directly in the UI
        $balances = $this->leaveBalanceService->getStaffBalances($staff, $currentSession);

        return view('school.human-resource.apply-leave.create', compact('balances'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string',
        ]);

        $staff = Auth::user()->staff;

        // H4: Null safety
        if (!$staff) {
            return redirect()->back()->with('error', 'No staff profile found for your account.');
        }

        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();
        if (!$currentSession) {
            return redirect()->back()->with('error', 'No active academic session found for this school.');
        }

        $leaveType = LeaveType::findOrFail($request->leave_type_id);
        $school = School::withoutGlobalScopes()->findOrFail($staff->school_id);

        $startDate = Carbon::parse($request->start_date);
        $endDate = Carbon::parse($request->end_date);

        // 1. Calculate requested days using the WorkingDayCalculator (excluding weekly off days and holidays)
        $workingDayBreakdown = $this->workingDayCalculator->calculate($school, $startDate, $endDate);
        $requestedDays = (float) $workingDayBreakdown['working_days'];

        if ($requestedDays <= 0) {
            return redirect()->back()->with('error', 'The requested dates consist entirely of weekly offs or holidays. No leave needs to be applied.');
        }

        // 2. Perform leave quota check if the leave type is a paid leave
        if ($leaveType->is_paid) {
            $balances = $this->leaveBalanceService->getStaffBalances($staff, $currentSession);
            $typeBalance = $balances->firstWhere('leave_type.id', $leaveType->id);

            if (!$typeBalance || (float) $typeBalance['remaining'] < $requestedDays) {
                $available = $typeBalance ? (float) $typeBalance['remaining'] : 0.00;
                return redirect()->back()->with('error', "Insufficient leave balance for {$leaveType->name}. Available: {$available} days. Requested: {$requestedDays} days.");
            }
        }

        // 3. Save Leave Request
        LeaveRequest::create([
            'staff_id' => $staff->id,
            'leave_type_id' => $request->leave_type_id,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'requested_days' => $requestedDays,
            'reason' => $request->reason,
            'status' => 'pending',
        ]);

        // 4. Force real-time refresh of allocations
        $this->leaveBalanceService->getStaffBalances($staff, $currentSession);

        return redirect()->route('school.apply-leave.index')->with('success', 'Leave request submitted successfully.');
    }
}
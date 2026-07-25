<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\LeaveRequest;
use App\Services\LeaveBalanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ApproveLeaveController extends Controller
{
    private LeaveBalanceService $leaveBalanceService;

    public function __construct(LeaveBalanceService $leaveBalanceService)
    {
        $this->leaveBalanceService = $leaveBalanceService;
    }

    /**
     * Display a listing of all pending leave requests.
     */
    public function index()
    {
        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();

        // Fetch all leave requests that are still pending, eager load staff and leave type info
        $pendingRequests = LeaveRequest::where('status', 'pending')
            ->with(['staff.user', 'leaveType'])
            ->latest()
            ->get();

        // Attach active balance information to each request for HR visibility
        if ($currentSession) {
            foreach ($pendingRequests as $request) {
                if ($request->staff) {
                    $balances = $this->leaveBalanceService->getStaffBalances($request->staff, $currentSession);
                    $typeBal = $balances->firstWhere('leave_type.id', $request->leave_type_id);
                    $request->remaining_balance = $typeBal ? $typeBal['remaining'] : 0.00;
                } else {
                    $request->remaining_balance = 0.00;
                }
            }
        } else {
            foreach ($pendingRequests as $request) {
                $request->remaining_balance = 0.00;
            }
        }

        return view('school.human-resource.approve-leave.index', compact('pendingRequests'));
    }

    /**
     * Update the status of a specific leave request.
     */
    public function update(Request $request, LeaveRequest $leaveRequest)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected',
        ]);

        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();

        // Update the status of the request
        $leaveRequest->update([
            'status' => $request->status,
            'approved_by' => Auth::id(), // Record who approved/rejected it
        ]);

        // Force a recalculation and persistent update in the leave_allocations table
        if ($currentSession && $leaveRequest->staff) {
            $this->leaveBalanceService->getStaffBalances($leaveRequest->staff, $currentSession);
        }

        return redirect()->route('school.approve-leave.index')->with('success', 'Leave request has been ' . $request->status . '.');
    }
}
<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    /**
     * Get a list of available leave types for the school.
     */
    public function getLeaveTypes(Request $request)
    {
        $leaveTypes = LeaveType::where('school_id', $request->user()->school_id)->get(['id', 'name']);
        return response()->json(['data' => $leaveTypes]);
    }

    /**
     * Get the leave request history for the authenticated staff member.
     */
    public function myRequests(Request $request)
    {
        $staff = $request->user()->staff;

        // A1: Null safety — user may not have a staff profile
        if (!$staff) {
            return response()->json(['message' => 'No staff profile found for your account.'], 403);
        }

        $myRequests = LeaveRequest::where('staff_id', $staff->id)
            ->with('leaveType:id,name') // Eager load the leave type name
            ->latest()
            ->paginate(15);

        return $myRequests;
    }

    /**
     * Allow a staff member to apply for leave.
     */
    public function apply(Request $request)
    {
        $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:1000',
        ]);

        $staff = $request->user()->staff;

        // A1: Null safety — user may not have a staff profile
        if (!$staff) {
            return response()->json(['message' => 'No staff profile found for your account.'], 403);
        }

        $leaveRequest = LeaveRequest::create([
            'school_id' => $request->user()->school_id,
            'staff_id' => $staff->id,
            'leave_type_id' => $request->leave_type_id,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'reason' => $request->reason,
            'status' => 'pending',
        ]);

        return response()->json(['message' => 'Leave request submitted successfully.', 'data' => $leaveRequest], 201);
    }

    /**
     * Get all leave requests for administrators to manage.
     * This requires 'hr.leave.approve' permission.
     */
    public function allRequests(Request $request)
    {
        if (! $request->user()->can('hr.leave.approve')) {
            return response()->json(['message' => 'You do not have permission to view all leave requests.'], 403);
        }

        $query = LeaveRequest::where('school_id', $request->user()->school_id)
                    ->with(['staff.user:id,name', 'leaveType:id,name']);

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        $allRequests = $query->latest()->paginate(20);

        return $allRequests;
    }

    /**
     * Update the status of a leave request (approve/reject).
     * This requires 'hr.leave.approve' permission.
     */
    public function updateRequestStatus(Request $request, LeaveRequest $leaveRequest)
    {
        if (! $request->user()->can('hr.leave.approve')) {
            return response()->json(['message' => 'You do not have permission to update leave requests.'], 403);
        }

        // Security check
        if ($leaveRequest->school_id !== $request->user()->school_id) {
            abort(404);
        }

        $request->validate([
            'status' => 'required|in:approved,rejected',
        ]);

        $leaveRequest->update([
            'status' => $request->status,
            'approved_by' => $request->user()->id,
        ]);

        return response()->json(['message' => 'Leave request has been ' . $request->status . '.']);
    }
}
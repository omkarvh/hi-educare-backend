<?php

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Illuminate\Http\Request;

class LeaveTypeController extends Controller
{
    public function index()
    {
        $leaveTypes = LeaveType::latest()->get();
        return view('school.human-resource.leave-types.index', compact('leaveTypes'));
    }

    public function create()
    {
        return view('school.human-resource.leave-types.create');
    }

    // H5: Replaced $request->all() with explicit field selection
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_paid' => 'nullable|boolean',
            'default_yearly_quota' => 'required|numeric|min:0',
            'enable_carry_forward' => 'nullable|boolean',
            'max_carry_forward_days' => 'nullable|numeric|min:0',
            'accrual_frequency' => 'required|string|in:accrued_fully,accrued_monthly_pro_rata',
        ]);

        LeaveType::create($request->only([
            'name',
            'description',
            'is_paid',
            'default_yearly_quota',
            'enable_carry_forward',
            'max_carry_forward_days',
            'accrual_frequency',
        ]));
        
        return redirect()->route('school.leave-types.index')->with('success', 'Leave Type created successfully.');
    }

    public function edit(LeaveType $leaveType)
    {
        return view('school.human-resource.leave-types.edit', compact('leaveType'));
    }

    // H5: Replaced $request->all() with explicit field selection
    public function update(Request $request, LeaveType $leaveType)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_paid' => 'nullable|boolean',
            'default_yearly_quota' => 'required|numeric|min:0',
            'enable_carry_forward' => 'nullable|boolean',
            'max_carry_forward_days' => 'nullable|numeric|min:0',
            'accrual_frequency' => 'required|string|in:accrued_fully,accrued_monthly_pro_rata',
        ]);

        $leaveType->update($request->only([
            'name',
            'description',
            'is_paid',
            'default_yearly_quota',
            'enable_carry_forward',
            'max_carry_forward_days',
            'accrual_frequency',
        ]));

        return redirect()->route('school.leave-types.index')->with('success', 'Leave Type updated successfully.');
    }

    // H3: Delete protection — prevent deletion if leave requests reference this type
    public function destroy(LeaveType $leaveType)
    {
        if (LeaveRequest::where('leave_type_id', $leaveType->id)->exists()) {
            return redirect()->route('school.leave-types.index')
                ->with('error', 'Cannot delete this leave type — leave requests are using it.');
        }

        $leaveType->delete();
        return redirect()->route('school.leave-types.index')->with('success', 'Leave Type deleted successfully.');
    }
}
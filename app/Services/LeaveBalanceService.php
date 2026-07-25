<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\LeaveAllocation;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Staff;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class LeaveBalanceService
{
    private WorkingDayCalculator $workingDayCalculator;

    public function __construct(WorkingDayCalculator $workingDayCalculator)
    {
        $this->workingDayCalculator = $workingDayCalculator;
    }

    /**
     * Get active leave balances for a staff member in a given academic session.
     * Lazily creates leave allocations if they don't exist yet.
     */
    public function getStaffBalances(Staff $staff, AcademicSession $session): Collection
    {
        $leaveTypes = LeaveType::where('school_id', $staff->school_id)->get();
        $balances = collect();

        foreach ($leaveTypes as $type) {
            $allocation = LeaveAllocation::where('academic_session_id', $session->id)
                ->where('staff_id', $staff->id)
                ->where('leave_type_id', $type->id)
                ->first();

            if (!$allocation) {
                $allocation = $this->createDefaultAllocation($staff, $session, $type);
            }

            // Calculate active usages dynamically to guarantee 100% real-time accuracy
            $approvedDays = LeaveRequest::where('staff_id', $staff->id)
                ->where('leave_type_id', $type->id)
                ->where('status', 'approved')
                ->sum('requested_days');

            $pendingDays = LeaveRequest::where('staff_id', $staff->id)
                ->where('leave_type_id', $type->id)
                ->where('status', 'pending')
                ->sum('requested_days');

            // Sync with DB allocation record to keep persistent state clean
            $allocation->update([
                'used_days' => $approvedDays,
                'pending_approval_days' => $pendingDays,
            ]);

            $totalAllocated = (float) $allocation->allocated_days + (float) $allocation->carried_forward_days;
            $remaining = max(0.00, $totalAllocated - $approvedDays - $pendingDays);

            $balances->push([
                'leave_type' => $type,
                'allocation' => $allocation,
                'total_allocated' => $totalAllocated,
                'used_days' => $approvedDays,
                'pending_approval_days' => $pendingDays,
                'remaining' => $remaining,
            ]);
        }

        return $balances;
    }

    /**
     * Creates a default allocation for a staff member based on leave type settings,
     * applying pro-rata rules for mid-year joiners.
     */
    public function createDefaultAllocation(Staff $staff, AcademicSession $session, LeaveType $type): LeaveAllocation
    {
        $allocatedDays = (float) $type->default_yearly_quota;

        // Parse academic session dates (Indian school session defaults: June 1st to May 31st)
        $parts = explode('-', $session->name);
        if (count($parts) === 2) {
            $startYear = (int) $parts[0];
            $endYear = (int) $parts[1];
            $sessionStart = Carbon::create($startYear, 6, 1)->startOfDay();
            $sessionEnd = Carbon::create($endYear, 5, 31)->endOfDay();
        } else {
            $sessionStart = Carbon::now()->startOfYear();
            $sessionEnd = Carbon::now()->endOfYear();
        }

        // Apply pro-rata if staff joined mid-session
        if ($staff->date_of_joining) {
            $joiningDate = Carbon::parse($staff->date_of_joining);
            if ($joiningDate->greaterThan($sessionStart) && $joiningDate->lessThan($sessionEnd)) {
                $totalMonths = 12;
                $monthsRemaining = (int) max(1, round($joiningDate->diffInMonths($sessionEnd)));
                $allocatedDays = round(($allocatedDays * ($monthsRemaining / $totalMonths)) * 2) / 2; // Round to nearest 0.5
            }
        }

        // Handle accrual frequency
        if ($type->accrual_frequency === 'accrued_monthly_pro_rata') {
            // If monthly accrual is set, only grant the months completed/passed since session start
            $currentDate = Carbon::now();
            $effectiveStart = $staff->date_of_joining 
                ? Carbon::parse($staff->date_of_joining)->max($sessionStart) 
                : $sessionStart;

            if ($currentDate->greaterThan($effectiveStart)) {
                $monthsPassed = (int) min(12, max(1, round($effectiveStart->diffInMonths($currentDate))));
                $allocatedDays = round(($allocatedDays * ($monthsPassed / 12)) * 2) / 2; // Round to nearest 0.5
            } else {
                $allocatedDays = 0.00; // Granted 0 at starting month if no time passed
            }
        }

        // Check if there was a previous session to carry forward leaves
        $carriedForward = 0.00;
        if ($type->enable_carry_forward) {
            $previousSession = AcademicSession::where('school_id', $session->school_id)
                ->where('id', '<', $session->id)
                ->orderBy('id', 'desc')
                ->first();

            if ($previousSession) {
                $prevAllocation = LeaveAllocation::where('academic_session_id', $previousSession->id)
                    ->where('staff_id', $staff->id)
                    ->where('leave_type_id', $type->id)
                    ->first();

                if ($prevAllocation) {
                    $prevTotalAllocated = (float) $prevAllocation->allocated_days + (float) $prevAllocation->carried_forward_days;
                    $prevUsed = (float) $prevAllocation->used_days;
                    $prevUnused = max(0.00, $prevTotalAllocated - $prevUsed);

                    if ($type->max_carry_forward_days !== null) {
                        $carriedForward = min($prevUnused, (float) $type->max_carry_forward_days);
                    } else {
                        $carriedForward = $prevUnused;
                    }
                }
            }
        }

        return LeaveAllocation::create([
            'school_id' => $staff->school_id,
            'academic_session_id' => $session->id,
            'staff_id' => $staff->id,
            'leave_type_id' => $type->id,
            'allocated_days' => $allocatedDays,
            'carried_forward_days' => $carriedForward,
            'used_days' => 0.00,
            'pending_approval_days' => 0.00,
        ]);
    }
}

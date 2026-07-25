<?php

namespace App\Services;

use App\Models\FeeGroup;
use App\Models\FeeType;
use App\Models\RouteStop;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use App\Models\TransportFeeProfile;
use App\Models\TransportRoute;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TransportFeeService
{
    /**
     * Assign transport fees to a student based on their route and stop.
     * Creates StudentFee + 12 monthly StudentFeeItem records.
     *
     * Skips silently if fare = 0 or profile is not configured.
     *
     * @throws \Exception if duplicate assignment detected
     */
    public function assignTransportFee(Student $student, TransportRoute $route, RouteStop $stop): ?StudentFee
    {
        $schoolId = $student->school_id;
        $profile = TransportFeeProfile::where('school_id', $schoolId)->first();

        // Silent skip: profile not configured
        if (!$profile || !$profile->isConfigured()) {
            Log::info("TransportFeeService: No active profile for school {$schoolId}. Skipping fee assignment.");
            return null;
        }

        // Skip if auto-assign is disabled
        if (!$profile->auto_assign_on_route) {
            return null;
        }

        // Determine effective fare: stop fare > 0 ? stop fare : route fare
        $fare = ((float) $stop->fare > 0) ? (float) $stop->fare : (float) $route->fare;

        // Silent skip: zero fare means free transport
        if ($fare <= 0) {
            Log::info("TransportFeeService: Fare is 0 for route {$route->id}, stop {$stop->id}. No fee created.");
            return null;
        }

        // Guard: prevent duplicate transport fee assignment
        $existingItems = StudentFeeItem::whereHas('studentFee', function ($q) use ($student) {
                $q->where('student_id', $student->id);
            })
            ->where('fee_type_id', $profile->fee_type_id)
            ->where('transport_route_id', $route->id)
            ->exists();

        if ($existingItems) {
            throw new \Exception("Transport fees are already assigned to this student for this route.");
        }

        $studentFee = null;

        DB::transaction(function () use ($student, $route, $stop, $profile, $fare, $schoolId, &$studentFee) {
            $now = now();
            $totalAmount = $fare * $profile->billing_months;

            // 1. Create the summary StudentFee record
            $studentFee = StudentFee::create([
                'school_id'    => $schoolId,
                'student_id'   => $student->id,
                'fee_group_id' => $profile->fee_group_id,
                'total_amount' => $totalAmount,
                'paid_amount'  => 0,
                'due_amount'   => $totalAmount,
                'status'       => 'unpaid',
            ]);

            // 2. Create monthly fee items
            $sessionStart = Carbon::parse($profile->session_start_date);

            $itemsData = [];
            for ($month = 0; $month < $profile->billing_months; $month++) {
                $dueDate = $sessionStart->copy()->addMonths($month);
                // Set the due day, capping at month's last day
                $dueDay = min((int) $profile->due_day_of_month, $dueDate->daysInMonth);
                $dueDate->day($dueDay);

                $itemsData[] = [
                    'school_id'          => $schoolId,
                    'student_fee_id'     => $studentFee->id,
                    'fee_type_id'        => $profile->fee_type_id,
                    'transport_route_id' => $route->id,
                    'route_stop_id'      => $stop->id,
                    'demand_date'        => $now->toDateString(),
                    'due_date'           => $dueDate->toDateString(),
                    'amount'             => $fare,
                    'paid_amount'        => 0,
                    'discount_amount'    => 0,
                    'fine_amount'        => 0,
                    'due_amount'         => $fare,
                    'status'             => 'unpaid',
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ];
            }

            StudentFeeItem::insert($itemsData);
        });

        return $studentFee;
    }

    /**
     * Remove transport fee items for a student.
     * Only removes fully unpaid items. Throws if any payments exist.
     *
     * @throws \Exception if student has paid transport fees
     */
    public function removeTransportFee(Student $student): int
    {
        $schoolId = $student->school_id;
        $profile = TransportFeeProfile::where('school_id', $schoolId)->first();

        if (!$profile) {
            return 0;
        }

        // Find all transport-related StudentFee records for this student
        $transportFees = StudentFee::where('student_id', $student->id)
            ->where('fee_group_id', $profile->fee_group_id)
            ->whereHas('items', function ($q) {
                $q->whereNotNull('transport_route_id');
            })
            ->get();

        if ($transportFees->isEmpty()) {
            return 0;
        }

        $deletedCount = 0;

        DB::transaction(function () use ($transportFees, &$deletedCount) {
            foreach ($transportFees as $studentFee) {
                // Check if ANY transport item has been paid
                $hasPaidItems = $studentFee->items()
                    ->whereNotNull('transport_route_id')
                    ->where('paid_amount', '>', 0)
                    ->exists();

                if ($hasPaidItems) {
                    throw new \Exception(
                        "Cannot remove transport fees. Student has paid transport fee installments. " .
                        "Please revert payments first before unassigning."
                    );
                }

                // Safe: delete all unpaid transport items
                $transportItemIds = $studentFee->items()
                    ->whereNotNull('transport_route_id')
                    ->pluck('id');

                StudentFeeItem::whereIn('id', $transportItemIds)->delete();

                // If no items remain, delete the parent StudentFee
                if ($studentFee->items()->count() === 0) {
                    $studentFee->delete();
                } else {
                    // Recalculate if mixed fee group
                    $studentFee->recalculate();
                }

                $deletedCount++;
            }
        });

        return $deletedCount;
    }

    /**
     * Check if any fee items are linked to this transport route.
     */
    public function hasTransportFees(TransportRoute $route): bool
    {
        return StudentFeeItem::where('transport_route_id', $route->id)->exists();
    }

    /**
     * Count students with fee items linked to this route.
     */
    public function getAssignedFeeStudentCount(TransportRoute $route): int
    {
        return StudentFeeItem::where('transport_route_id', $route->id)
            ->distinct('student_fee_id')
            ->count('student_fee_id');
    }

    /**
     * Check if any fee items are linked to this stop.
     */
    public function hasTransportFeesForStop(RouteStop $stop): bool
    {
        return StudentFeeItem::where('route_stop_id', $stop->id)->exists();
    }

    /**
     * Count students with fee items linked to this stop.
     */
    public function getAssignedFeeStudentCountForStop(RouteStop $stop): int
    {
        return StudentFeeItem::where('route_stop_id', $stop->id)
            ->distinct('student_fee_id')
            ->count('student_fee_id');
    }
}

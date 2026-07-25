<?php

declare(strict_types=1);

namespace App\Services\Fees;

use App\Models\AcademicSession;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\StudentFeeItem;
use App\Models\StudentSession;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared query logic for the "Due Fees" report — one row per student with all
 * fee groups aggregated, an optional demand-date window, a per-fee-group
 * breakdown, and summary totals.
 *
 * Extracted from the web {@see \App\Http\Controllers\School\Fees\DueFeesController}
 * so the web report and the staff-app API speak the exact same numbers. Every
 * method takes an optional `$studentIds` scope: pass null for the whole school,
 * a class roster for the web filter, or a teacher's allotted-section roster for
 * the mobile app.
 */
class DueFeesQuery
{
    /** Resolve the optional demand-date window from a filter selection. */
    public function resolveDemandDate(string $filterType, ?string $dueDate = null): ?Carbon
    {
        return match ($filterType) {
            'this_month'    => Carbon::now()->endOfMonth(),
            'this_quarter'  => Carbon::now()->endOfQuarter(),
            'next_6_months' => Carbon::now()->addMonths(6)->endOfMonth(),
            'custom'        => $dueDate ? Carbon::parse($dueDate)->endOfDay() : null,
            default         => null, // 'all'
        };
    }

    /**
     * Aggregated, paginatable query: one row per student who still owes money
     * (within the demand window, when set). Eager-loads the fee groups so the
     * breakdown can render without N+1s.
     *
     * @param array<int>|null $studentIds null = whole school (school scope still applies)
     */
    public function studentsQuery(?Carbon $demandDate, ?array $studentIds = null): Builder
    {
        $query = Student::query();

        if ($studentIds !== null) {
            $query->whereIn('students.id', $studentIds);
        }

        if ($demandDate) {
            // feeItems is a hasManyThrough that joins student_fees, so due_date /
            // due_amount must be table-qualified to avoid an ambiguous column.
            $itemInWindow = fn ($q) => $q->where('student_fee_items.due_date', '<=', $demandDate);
            $itemDueInWindow = fn ($q) => $q->where('student_fee_items.due_date', '<=', $demandDate)
                ->where('student_fee_items.due_amount', '>', 0);

            $query->whereHas('feeItems', $itemDueInWindow)
                ->withSum(['feeItems as agg_total' => $itemInWindow], 'amount')
                ->withSum(['feeItems as agg_paid' => $itemInWindow], 'paid_amount')
                ->withSum(['feeItems as agg_due' => $itemInWindow], 'due_amount')
                ->withSum('studentFees as agg_discount', 'discount_amount')
                ->withMin(['feeItems as agg_min_date' => $itemDueInWindow], 'due_date')
                ->withMax(['feeItems as agg_max_date' => $itemDueInWindow], 'due_date')
                ->withCount(['studentFees as agg_groups' => fn ($q) => $q->where('due_amount', '>', 0)])
                ->with(['studentFees' => fn ($q) => $q->with('feeGroup', 'items')]);
        } else {
            $feeWithDue = fn ($q) => $q->where('due_amount', '>', 0);

            $query->whereHas('studentFees', $feeWithDue)
                ->withSum(['studentFees as agg_total' => $feeWithDue], 'total_amount')
                ->withSum(['studentFees as agg_paid' => $feeWithDue], 'paid_amount')
                ->withSum(['studentFees as agg_discount' => $feeWithDue], 'discount_amount')
                ->withSum(['studentFees as agg_due' => $feeWithDue], 'due_amount')
                ->withCount(['studentFees as agg_groups' => $feeWithDue])
                ->withMin(['feeItems as agg_min_date' => fn ($q) => $q->where('student_fee_items.due_amount', '>', 0)], 'due_date')
                ->withMax(['feeItems as agg_max_date' => fn ($q) => $q->where('student_fee_items.due_amount', '>', 0)], 'due_date')
                ->with(['studentFees' => function ($q) use ($feeWithDue) {
                    $feeWithDue($q);
                    $q->with('feeGroup', 'items');
                }]);
        }

        return $query;
    }

    /**
     * Summary totals across ALL matching students (not just one page).
     *
     * @param array<int>|null $studentIds
     * @return array{students:int,total:float,paid:float,discount:float,due:float}
     */
    public function summary(?Carbon $demandDate, ?array $studentIds = null): array
    {
        if ($demandDate) {
            $row = StudentFeeItem::query()
                ->join('student_fees', 'student_fees.id', '=', 'student_fee_items.student_fee_id')
                ->where('student_fee_items.due_date', '<=', $demandDate)
                ->where('student_fee_items.due_amount', '>', 0)
                ->when($studentIds !== null, fn ($q) => $q->whereIn('student_fees.student_id', $studentIds))
                ->selectRaw('COUNT(DISTINCT student_fees.student_id) students,
                             COALESCE(SUM(student_fee_items.amount),0) total,
                             COALESCE(SUM(student_fee_items.paid_amount),0) paid,
                             COALESCE(SUM(student_fee_items.due_amount),0) due')
                ->first();

            $discount = StudentFee::query()
                ->where('due_amount', '>', 0)
                ->when($studentIds !== null, fn ($q) => $q->whereIn('student_id', $studentIds))
                ->sum('discount_amount');

            return [
                'students' => (int) $row->students,
                'total'    => (float) $row->total,
                'paid'     => (float) $row->paid,
                'discount' => (float) $discount,
                'due'      => (float) $row->due,
            ];
        }

        $row = StudentFee::query()
            ->where('due_amount', '>', 0)
            ->when($studentIds !== null, fn ($q) => $q->whereIn('student_id', $studentIds))
            ->selectRaw('COUNT(DISTINCT student_id) students,
                         COALESCE(SUM(total_amount),0) total,
                         COALESCE(SUM(paid_amount),0) paid,
                         COALESCE(SUM(discount_amount),0) discount,
                         COALESCE(SUM(due_amount),0) due')
            ->first();

        return [
            'students' => (int) $row->students,
            'total'    => (float) $row->total,
            'paid'     => (float) $row->paid,
            'discount' => (float) $row->discount,
            'due'      => (float) $row->due,
        ];
    }

    /**
     * Per-fee-group breakdown for one student (only groups with an outstanding
     * balance in the window). Returns plain arrays — the caller renders HTML
     * (web) or JSON (app).
     *
     * @return array<int, array{fee_group:string,due_date:string,total:float,paid:float,discount:float,due:float}>
     */
    public function breakdown(Student $student, ?Carbon $demandDate): array
    {
        $rows = [];

        foreach ($student->studentFees as $fee) {
            if ($demandDate) {
                $items = $fee->items->where('due_date', '<=', $demandDate);
                if ($items->isEmpty()) {
                    continue;
                }
                $total = (float) $items->sum('amount');
                $paid  = (float) $items->sum('paid_amount');
                $due   = (float) $items->sum('due_amount');
                $dates = $items->where('due_amount', '>', 0)->pluck('due_date')->filter();
            } else {
                if ((float) ($fee->due_amount ?? 0) <= 0) {
                    continue;
                }
                $total = (float) $fee->total_amount;
                $paid  = (float) $fee->paid_amount;
                $due   = (float) $fee->due_amount;
                $dates = $fee->items->where('due_amount', '>', 0)->pluck('due_date')->filter();
            }

            $rows[] = [
                'fee_group' => $fee->feeGroup->name ?? 'N/A',
                'due_date'  => $this->formatDateRange($dates->min(), $dates->max()),
                'total'     => $total,
                'paid'      => $paid,
                'discount'  => (float) $fee->discount_amount,
                'due'       => $due,
            ];
        }

        return $rows;
    }

    /**
     * Student IDs enrolled in the given class/section for the current session.
     * Returns null when neither is provided (= no restriction).
     *
     * @return array<int>|null
     */
    public function rosterIds(?int $classId, ?int $sectionId): ?array
    {
        if (!$classId && !$sectionId) {
            return null;
        }

        $sessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();
        if (!$sessionId) {
            return [];
        }

        return StudentSession::where('academic_session_id', $sessionId)
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->pluck('student_id')
            ->all();
    }

    /** "05 Jan 2026 - 05 Dec 2026" / single date / "N/A". */
    public function formatDateRange($min, $max): string
    {
        if (!$min) {
            return 'N/A';
        }
        $minF = Carbon::parse($min)->format('d M Y');
        if ($max && $max !== $min) {
            return $minF . ' - ' . Carbon::parse($max)->format('d M Y');
        }

        return $minF;
    }
}

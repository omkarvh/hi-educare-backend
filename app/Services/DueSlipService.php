<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\DueSlip;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentFeeItem;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DueSlipService
{
    /**
     * Get all class+section combinations that have active students in the current session.
     *
     * @return Collection<int, array{class_id: int, section_id: int, class_name: string, section_name: string, student_count: int}>
     */
    public function getClassSectionsForMonth(Carbon $month): Collection
    {
        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->current();

        return DB::table('student_session as ss')
            ->join('students as s', 's.id', '=', 'ss.student_id')
            ->join('school_classes as sc', 'sc.id', '=', 'ss.school_class_id')
            ->join('sections as sec', 'sec.id', '=', 'ss.section_id')
            ->where('ss.academic_session_id', $currentSession->id)
            ->where('s.status', 'active')
            ->where('s.school_id', Auth::user()->school_id)
            ->groupBy('ss.school_class_id', 'ss.section_id', 'sc.name', 'sec.name')
            ->select([
                'ss.school_class_id as class_id',
                'ss.section_id as section_id',
                'sc.name as class_name',
                'sec.name as section_name',
                DB::raw('COUNT(ss.student_id) as student_count'),
            ])
            // Aliased join, so levelOrderSql() is given the alias. MIN() because
            // this is grouped — see docs/class-ordering-consistency-plan.md §4.1.
            ->orderByRaw('MIN(' . SchoolClass::levelOrderSql('sc') . ')')
            ->orderBy('sc.name')
            ->orderBy('sec.name')
            ->get();
    }

    /**
     * Generate due slip data for all students in a class+section for the given month.
     *
     * @return Collection<int, array{student: Student, previous_due: float, current_items: Collection, current_month_total: float, total_balance_due: float, due_slip: DueSlip}>
     */
    public function generateSlipData(int $classId, int $sectionId, Carbon $month): Collection
    {
        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->current();
        $schoolId = Auth::user()->school_id;

        $firstDay = $month->copy()->startOfMonth();
        $lastDay = $month->copy()->endOfMonth();

        // Fetch all active students in this class+section
        $students = Student::where('school_id', $schoolId)
            ->where('status', 'active')
            ->whereHas('sessions', function ($q) use ($classId, $sectionId, $currentSession) {
                $q->where('school_class_id', $classId)
                    ->where('section_id', $sectionId)
                    ->where('academic_session_id', $currentSession->id);
            })
            ->with([
                'studentFees.items' => function ($q) {
                    $q->with('feeType:id,name');
                },
            ])
            ->orderByRaw('CAST(roll_no AS UNSIGNED), roll_no')
            ->get();

        if ($students->isEmpty()) {
            return collect();
        }

        return DB::transaction(function () use ($students, $firstDay, $lastDay, $schoolId) {
            // Get max slip_number for this school atomically
            $maxSlipNumber = DueSlip::where('school_id', $schoolId)
                ->lockForUpdate()
                ->max('slip_number') ?? 0;

            $slipData = collect();
            $nextSlipNumber = $maxSlipNumber + 1;

            foreach ($students as $student) {
                // Flatten all fee items for this student
                $allItems = $student->studentFees->flatMap->items;

                if ($allItems->isEmpty()) {
                    continue;
                }

                // Previous Due: all unpaid items with due_date before this month
                $previousItems = $allItems
                    ->where('due_date', '<', $firstDay->toDateString())
                    ->where('status', '!=', 'paid');

                $previousDue = (float) $previousItems->sum('due_amount');

                // Current Month Fees: items with demand_date in this month AND not already in previousItems
                $currentItems = $allItems->filter(function ($item) use ($firstDay, $lastDay, $previousItems) {
                    if ($item->status === 'paid' || $previousItems->contains('id', $item->id)) {
                        return false;
                    }
                    $demandDate = Carbon::parse($item->demand_date);
                    return $demandDate->between($firstDay, $lastDay);
                });

                $currentMonthTotal = (float) $currentItems->sum('due_amount');
                $totalBalanceDue = $previousDue + $currentMonthTotal;

                // Skip students with zero balance
                if ($totalBalanceDue <= 0) {
                    continue;
                }

                // Fetch existing slip or initialize a new one
                $dueSlip = DueSlip::firstOrNew([
                    'school_id' => $schoolId,
                    'student_id' => $student->id,
                    'month' => $firstDay->toDateString(),
                ]);

                // Update amounts
                $dueSlip->previous_due = $previousDue;
                $dueSlip->current_month_total = $currentMonthTotal;
                $dueSlip->total_balance_due = $totalBalanceDue;

                // Assign sequential number only if creating a new record
                if (!$dueSlip->exists) {
                    $dueSlip->slip_number = $nextSlipNumber;
                    $dueSlip->slip_code = 'DS-' . str_pad($nextSlipNumber, 6, '0', STR_PAD_LEFT);
                    $nextSlipNumber++;
                }

                $dueSlip->save();

                $slipData->push([
                    'student' => $student,
                    'previous_items' => $previousItems,
                    'previous_due' => $previousDue,
                    'current_items' => $currentItems,
                    'current_month_total' => $currentMonthTotal,
                    'total_balance_due' => $totalBalanceDue,
                    'due_slip' => $dueSlip,
                ]);
            }

            return $slipData;
        });
    }

    /**
     * Convert a number to words (reuse existing pattern from FeeDeposit).
     */
    public static function numberToWords(float $number): string
    {
        $ones = [
            '',
            'One',
            'Two',
            'Three',
            'Four',
            'Five',
            'Six',
            'Seven',
            'Eight',
            'Nine',
            'Ten',
            'Eleven',
            'Twelve',
            'Thirteen',
            'Fourteen',
            'Fifteen',
            'Sixteen',
            'Seventeen',
            'Eighteen',
            'Nineteen'
        ];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        if ($number <= 0) {
            return 'Zero';
        }

        $number = (int) round($number);

        $convert = function ($num) use (&$convert, $ones, $tens): string {
            if ($num < 20) {
                return $ones[$num];
            }
            if ($num < 100) {
                return $tens[intdiv($num, 10)] . ($num % 10 ? ' ' . $ones[$num % 10] : '');
            }
            if ($num < 1000) {
                return $ones[intdiv($num, 100)] . ' Hundred' . ($num % 100 ? ' and ' . $convert($num % 100) : '');
            }
            if ($num < 100000) {
                return $convert(intdiv($num, 1000)) . ' Thousand' . ($num % 1000 ? ' ' . $convert($num % 1000) : '');
            }
            if ($num < 10000000) {
                return $convert(intdiv($num, 100000)) . ' Lakh' . ($num % 100000 ? ' ' . $convert($num % 100000) : '');
            }
            return $convert(intdiv($num, 10000000)) . ' Crore' . ($num % 10000000 ? ' ' . $convert($num % 10000000) : '');
        };

        return $convert($number) . ' Only';
    }
}

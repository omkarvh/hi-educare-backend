<?php

namespace App\Services;

use App\Models\School;
use App\Models\FeeDeposit;
use App\Models\Income;
use App\Models\Expense;
use App\Models\StudentFee;
use App\Models\StudentAttendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DailySummaryService
{
    protected School $school;
    protected Carbon $date;
    protected string $tz;

    /**
     * @param School      $school
     * @param Carbon|null $date  The day to report on. Defaults to *yesterday*
     *                           in the school's own timezone — the summary is
     *                           sent the next morning, so "today" (which the
     *                           previous version used) is almost always empty
     *                           and produced the all-zero emails.
     */
    public function __construct(School $school, ?Carbon $date = null)
    {
        $this->school = $school;
        $this->tz = $school->timezone ?: config('app.timezone', 'UTC');
        $this->date = $date ? $date->copy() : Carbon::yesterday($this->tz);
    }

    /**
     * Generate the full summary report.
     */
    public function generateReport(): array
    {
        $feeCollections = $this->getFeeCollections($this->date);
        $incomes        = $this->getIncomes($this->date);
        $expenses       = $this->getExpenses($this->date);
        $attendance     = $this->getAttendanceStats($this->date);

        $totalRevenue = $feeCollections['total'] + $incomes['total'];
        $netCashFlow  = $totalRevenue - $expenses['total'];

        // Day-over-day comparison (previous day's revenue).
        $prevDate    = $this->date->copy()->subDay();
        $prevRevenue = $this->getFeeCollections($prevDate)['total'] + $this->getIncomes($prevDate)['total'];

        return [
            'school_name'      => $this->school->name,
            'report_date'      => $this->date->format('F d, Y'),
            'report_day'       => $this->date->format('l'),
            'currency_symbol'  => $this->school->currency_symbol ?: '',
            'fee_collections'  => $feeCollections,
            'incomes'          => $incomes,
            'expenses'         => $expenses,
            'attendance'       => $attendance,
            'total_revenue'    => $totalRevenue,
            'net_cash_flow'    => $netCashFlow,
            'payment_modes'    => $this->getPaymentModeBreakdown($this->date),
            'top_expenses'     => $this->getTopExpenses($this->date),
            'top_incomes'      => $this->getTopIncomes($this->date),
            'month_to_date'    => $this->getMonthToDateCollections(),
            'outstanding_dues' => $this->getOutstandingDues(),
            'comparison'       => [
                'prev_revenue' => $prevRevenue,
                'delta'        => $totalRevenue - $prevRevenue,
                'trend'        => $totalRevenue <=> $prevRevenue, // -1 down, 0 flat, 1 up
            ],
            // Whether anything financial happened on the day, so the caller can
            // choose to skip or clearly flag an idle day.
            'has_activity'     => ($feeCollections['count'] + $incomes['count'] + $expenses['count']) > 0,
        ];
    }

    /**
     * Attendance summary for the date.
     */
    protected function getAttendanceStats(Carbon $date): array
    {
        $stats = StudentAttendance::where('school_id', $this->school->id)
            ->whereDate('attendance_date', $date)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $present = (int) ($stats['present'] ?? 0);
        $total   = array_sum($stats);

        return [
            'present'    => $present,
            'absent'     => (int) ($stats['absent'] ?? 0),
            'late'       => (int) ($stats['late'] ?? 0),
            'half_day'   => (int) ($stats['half_day'] ?? 0),
            'total'      => $total,
            'percentage' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
        ];
    }

    /**
     * Total fee collections for the date.
     */
    protected function getFeeCollections(Carbon $date): array
    {
        $agg = FeeDeposit::where('school_id', $this->school->id)
            ->whereDate('payment_date', $date)
            ->selectRaw('COALESCE(SUM(amount), 0) as total, COUNT(*) as count')
            ->first();

        return [
            'total' => (float) $agg->total,
            'count' => (int) $agg->count,
        ];
    }

    /**
     * Total other incomes for the date.
     */
    protected function getIncomes(Carbon $date): array
    {
        $agg = Income::where('school_id', $this->school->id)
            ->whereDate('date', $date)
            ->selectRaw('COALESCE(SUM(amount), 0) as total, COUNT(*) as count')
            ->first();

        return [
            'total' => (float) $agg->total,
            'count' => (int) $agg->count,
        ];
    }

    /**
     * Total expenses for the date.
     */
    protected function getExpenses(Carbon $date): array
    {
        $agg = Expense::where('school_id', $this->school->id)
            ->whereDate('date', $date)
            ->selectRaw('COALESCE(SUM(amount), 0) as total, COUNT(*) as count')
            ->first();

        return [
            'total' => (float) $agg->total,
            'count' => (int) $agg->count,
        ];
    }

    /**
     * Break fee collections down by payment mode (cash / online / cheque …).
     */
    protected function getPaymentModeBreakdown(Carbon $date): array
    {
        return FeeDeposit::where('school_id', $this->school->id)
            ->whereDate('payment_date', $date)
            ->select('payment_mode', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as count'))
            ->groupBy('payment_mode')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'mode'  => $row->payment_mode ?: 'Unknown',
                'total' => (float) $row->total,
                'count' => (int) $row->count,
            ])
            ->toArray();
    }

    /**
     * Largest individual expenses of the day (max 5).
     */
    protected function getTopExpenses(Carbon $date): array
    {
        return Expense::where('school_id', $this->school->id)
            ->whereDate('date', $date)
            ->orderByDesc('amount')
            ->limit(5)
            ->get(['name', 'amount'])
            ->map(fn ($e) => ['name' => $e->name ?: 'Expense', 'amount' => (float) $e->amount])
            ->toArray();
    }

    /**
     * Largest individual "other income" entries of the day (max 5).
     */
    protected function getTopIncomes(Carbon $date): array
    {
        return Income::where('school_id', $this->school->id)
            ->whereDate('date', $date)
            ->orderByDesc('amount')
            ->limit(5)
            ->get(['name', 'amount'])
            ->map(fn ($i) => ['name' => $i->name ?: 'Income', 'amount' => (float) $i->amount])
            ->toArray();
    }

    /**
     * Fee + other-income collected from the 1st of the month through the
     * report date (inclusive) — gives admins running context, not just one day.
     */
    protected function getMonthToDateCollections(): float
    {
        $start = $this->date->copy()->startOfMonth()->toDateString();
        $end   = $this->date->toDateString();

        $fees = FeeDeposit::where('school_id', $this->school->id)
            ->whereBetween('payment_date', [$start, $end])
            ->sum('amount');

        $income = Income::where('school_id', $this->school->id)
            ->whereBetween('date', [$start, $end])
            ->sum('amount');

        return (float) ($fees + $income);
    }

    /**
     * Current outstanding fee dues snapshot (not date-scoped — student_fees has
     * no dated history; see project notes on fees having no session key).
     */
    protected function getOutstandingDues(): array
    {
        $base = StudentFee::where('school_id', $this->school->id)
            ->where('due_amount', '>', 0);

        return [
            'total'    => (float) (clone $base)->sum('due_amount'),
            'students' => (int) (clone $base)->distinct('student_id')->count('student_id'),
        ];
    }
}

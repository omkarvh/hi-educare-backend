<?php

namespace App\Services\Ai;

use App\Models\School;
use App\Models\FeeDeposit;
use App\Models\Expense;
use App\Models\StudentFee; // Added
use App\Models\StudentFeeItem; // Added
use App\Models\Student; // Added
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AiFinancialService
{
    /**
     * Get Profit vs Loss summary for the current month and year.
     */
    public function getProfitLoss(School $school): array
    {
        $startDate = now()->startOfMonth();
        $endDate = now()->endOfMonth();

        // Income (Fee Collections)
        $incomeQuery = FeeDeposit::where('school_id', $school->id)
            ->whereBetween('payment_date', [$startDate, $endDate]);
            
        $totalIncome = $incomeQuery->sum('amount');
        
        // Income Breakdown by Mode
        $incomeByMode = FeeDeposit::where('school_id', $school->id)
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->select('payment_mode', DB::raw('sum(amount) as total'))
            ->groupBy('payment_mode')
            ->pluck('total', 'payment_mode')
            ->toArray();

        // Recent Income Transactions
        $recentIncome = FeeDeposit::where('school_id', $school->id)
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->with(['studentFee.student', 'studentFee.feeGroup'])
            ->latest('payment_date')
            ->limit(15)
            ->get()
            ->map(fn($d) => [
                'date' => $d->payment_date->format('d M'),
                'student' => $d->studentFee->student->first_name ?? 'Unknown',
                'amount' => $d->amount,
                'mode' => $d->payment_mode,
                'type' => $d->studentFee->feeGroup->name ?? 'Fee',
                'receipt' => $d->receipt_no
            ])->toArray();

        // Expenses
        $expenseQuery = Expense::where('school_id', $school->id)
            ->whereBetween('date', [$startDate, $endDate]);
            
        $totalExpense = $expenseQuery->sum('amount');

        // Recent Expenses
        $recentExpenses = Expense::where('school_id', $school->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->latest('date')
            ->limit(15)
            ->get()
            ->map(fn($e) => [
                'date' => $e->date->format('d M'),
                'name' => $e->name,
                'amount' => $e->amount,
                'ref' => $e->invoice_number
            ])->toArray();

        $profitLoss = $totalIncome - $totalExpense;
        $status = $profitLoss >= 0 ? 'Profit' : 'Loss';

        return [
            'period' => $startDate->format('F Y'),
            'currency' => $school->currency_symbol,
            'summary' => [
                'total_income' => number_format($totalIncome, 2),
                'total_expense' => number_format($totalExpense, 2),
                'net_result' => $status,
                'net_amount' => number_format(abs($profitLoss), 2),
            ],
            'income_breakdown' => $incomeByMode,
            'recent_income_transactions' => $recentIncome,
            'recent_expense_transactions' => $recentExpenses,
            'insight' => "Net $status: " . $school->currency_symbol . number_format(abs($profitLoss), 2)
        ];
    }

    /**
     * Get Fee Collection Trends for the last 6 months.
     */
    public function getFeeTrends(School $school): array
    {
        $trends = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $start = $date->copy()->startOfMonth();
            $end = $date->copy()->endOfMonth();

            $amount = FeeDeposit::where('school_id', $school->id)
                ->whereBetween('payment_date', [$start, $end])
                ->sum('amount');

            $trends[] = [
                'month' => $date->format('M Y'),
                'collection' => $amount,
                'formatted' => $school->currency_symbol . number_format($amount, 2)
            ];
        }

        return [
            'trend_summary' => 'Fee collection history for the last 6 months.',
            'data' => $trends
        ];
    }

    /**
     * Get Daily Fee Collection Summary with detailed transactions.
     */
    public function getDailyCollectionDetails(School $school): array
    {
        $today      = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();

        // Get detailed transactions for today
        $todaysTransactions = FeeDeposit::where('school_id', $school->id)
            ->whereDate('payment_date', $today)
            ->with(['studentFee.student', 'studentFee.feeGroup'])
            ->latest('created_at')
            ->limit(50)
            ->get()
            ->map(fn($d) => [
                'student' => ($d->studentFee->student->first_name ?? '') . ' ' . ($d->studentFee->student->last_name ?? ''),
                'amount'  => $d->amount,
                'mode'    => $d->payment_mode,
                'group'   => $d->studentFee->feeGroup->name ?? 'Fee',
                'receipt' => $d->receipt_no
            ])->toArray();

        return [
            'currency_symbol'      => school_currency_symbol($school),
            'collected_today'      => (float) FeeDeposit::where('school_id', $school->id)->whereDate('payment_date', $today)->sum('amount'),
            'collected_this_month' => (float) FeeDeposit::where('school_id', $school->id)->where('payment_date', '>=', $monthStart)->sum('amount'),
            'todays_transactions'  => $todaysTransactions,
        ];
    }

    /**
     * Get Comprehensive Due Fees Summary (Overdue, Current Month, Next Month).
     */
    public function getDuesSummary(School $school): array
    {
        $today = Carbon::today();
        $startOfMonth = $today->copy()->startOfMonth();
        $endOfMonth = $today->copy()->endOfMonth();
        $nextMonthStart = $today->copy()->addMonth()->startOfMonth();
        $nextMonthEnd = $today->copy()->addMonth()->endOfMonth();

        // 1. Total Outstanding (All time)
        // We use StudentFee for global total as it sums up items
        $totalOutstanding = StudentFee::where('school_id', $school->id)
            ->sum('due_amount');

        // 2. Overdue (Due date passed)
        $overdueAmount = StudentFeeItem::whereHas('studentFee', fn($q) => $q->where('school_id', $school->id))
            ->where('due_date', '<', $today)
            ->where('status', '!=', 'paid')
            ->sum('due_amount');

        // 3. Due This Month
        $dueThisMonth = StudentFeeItem::whereHas('studentFee', fn($q) => $q->where('school_id', $school->id))
            ->whereBetween('due_date', [$startOfMonth, $endOfMonth])
            ->sum('due_amount');

        // 4. Due Next Month
        $dueNextMonth = StudentFeeItem::whereHas('studentFee', fn($q) => $q->where('school_id', $school->id))
            ->whereBetween('due_date', [$nextMonthStart, $nextMonthEnd])
            ->sum('due_amount');

        return [
            'total_outstanding' => number_format($totalOutstanding, 2),
            'overdue_amount' => number_format($overdueAmount, 2),
            'due_this_month' => number_format($dueThisMonth, 2) . " (" . $startOfMonth->format('M Y') . ")",
            'due_next_month' => number_format($dueNextMonth, 2) . " (" . $nextMonthStart->format('M Y') . ")",
            'currency' => $school->currency_symbol
        ];
    }

    /**
     * Get Total Dues Breakdown by Class.
     */
    public function getClassWiseDues(School $school): array
    {
        // Join StudentFee -> Student -> StudentSession -> SchoolClass
        $classDues = DB::table('student_fees')
            ->join('students', 'student_fees.student_id', '=', 'students.id')
            ->join('student_sessions', 'students.id', '=', 'student_sessions.student_id')
            ->join('school_classes', 'student_sessions.school_class_id', '=', 'school_classes.id')
            ->join('academic_sessions', 'student_sessions.academic_session_id', '=', 'academic_sessions.id')
            ->where('student_fees.school_id', $school->id)
            ->where('academic_sessions.is_current', true) // Only current session
            ->where('student_fees.due_amount', '>', 0)
            ->select('school_classes.class_name', DB::raw('SUM(student_fees.due_amount) as total_due'))
            ->groupBy('school_classes.class_name')
            ->orderByDesc('total_due')
            ->limit(10)
            ->get()
            ->map(fn($item) => [
                'class' => $item->class_name,
                'amount' => $school->currency_symbol . number_format($item->total_due, 2) . " Pending"
            ])->toArray();

        return [
            'breakdown' => $classDues
        ];
    }

    /**
     * Get a detailed Fee Ledger for a specific student.
     */
    public function getStudentLedger(School $school, string $studentName): array
    {
        $student = Student::where('school_id', $school->id)
            ->where(function($q) use ($studentName) {
                 $q->where('first_name', 'like', "%{$studentName}%")
                   ->orWhere('last_name', 'like', "%{$studentName}%")
                   ->orWhere(DB::raw("CONCAT(first_name, ' ', last_name)"), 'like', "%{$studentName}%");
            })->first();

        if (!$student) {
            return ['error' => "Student '{$studentName}' not found."];
        }

        // Get Assigned Fees (Debits)
        $fees = StudentFee::where('student_id', $student->id)
            ->with(['feeGroup', 'items.feeType'])
            ->get();
        
        $ledger = [];
        $totalAssigned = 0;
        $totalPaid = 0;

        foreach ($fees as $fee) {
            foreach ($fee->items as $item) {
                $ledger[] = [
                    'date' => $item->due_date ? $item->due_date->format('Y-m-d') : 'N/A',
                    'description' => ($item->feeType->name ?? 'Fee') . " [" . ($fee->feeGroup->name ?? 'General') . "]",
                    'type' => 'Debit',
                    'amount' => $item->amount,
                    'balance_after' => 0 // Calculated later
                ];
                $totalAssigned += $item->amount;
            }
        }

        // Get Payments (Credits)
        $payments = FeeDeposit::whereHas('studentFee', function($q) use ($student) {
                $q->where('student_id', $student->id);
            })
            ->get();

        foreach ($payments as $payment) {
            $ledger[] = [
                'date' => $payment->payment_date->format('Y-m-d'),
                'description' => "Payment (" . $payment->payment_mode . ") #" . $payment->receipt_no,
                'type' => 'Credit',
                'amount' => $payment->amount,
                'balance_after' => 0
            ];
            $totalPaid += $payment->amount;
        }

        // Sort by date
        usort($ledger, fn($a, $b) => strcmp($a['date'], $b['date']));

        // Calculate Running Balance
        $runningBalance = 0;
        foreach ($ledger as &$entry) {
            if (str_contains($entry['type'], 'Debit')) {
                $runningBalance += $entry['amount'];
            } else {
                $runningBalance -= $entry['amount'];
            }
            $entry['balance_after'] = $runningBalance;
            $entry['amount'] = number_format($entry['amount'], 2);
            $entry['balance_after'] = number_format($entry['balance_after'], 2);
        }

        return [
            'student' => $student->full_name,
            'class' => $student->currentSession?->schoolClass->class_name ?? 'N/A',
            'summary' => [
                'total_assigned' => number_format($totalAssigned, 2),
                'total_paid' => number_format($totalPaid, 2),
                'balance_due' => number_format($totalAssigned - $totalPaid, 2)
            ],
            'ledger_entries' => $ledger,
            'currency' => $school->currency_symbol
        ];
    }

    /**
     * Get Overall Collection Status (Assigned vs Paid vs Due).
     */
    public function getCollectionStats(School $school): array
    {
        $stats = StudentFee::where('school_id', $school->id)
            ->select(
                DB::raw('SUM(total_amount) as assigned'),
                DB::raw('SUM(paid_amount) as paid'),
                DB::raw('SUM(due_amount) as due'),
                DB::raw('SUM(discount_amount) as discount')
            )->first();

        return [
            'assigned' => number_format($stats->assigned, 2),
            'paid' => number_format($stats->paid, 2),
            'due' => number_format($stats->due, 2),
            'discount' => number_format($stats->discount, 2),
            'collection_percentage' => $stats->assigned > 0 ? round(($stats->paid / $stats->assigned) * 100, 1) . '%' : '0%',
            'currency' => $school->currency_symbol
        ];
    }
}

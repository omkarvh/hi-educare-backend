<?php

namespace App\Http\Controllers\School\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\FeeDeposit;
use App\Models\Income;
use App\Models\JournalEntry;
use App\Models\LedgerAccount;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AccountsDashboardController extends Controller
{
    /**
     * The accountant's home: cash position, month-to-date money flow, a rolling
     * 12-month income-vs-expense chart, and the most recent journal vouchers.
     */
    public function index(): View
    {
        $today      = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd   = $today->copy()->endOfMonth();

        // --- Stat cards (school-scoped via global scope) --------------------
        $todayCollection = (float) FeeDeposit::whereDate('payment_date', $today)->sum('amount');

        $monthFee     = (float) FeeDeposit::whereBetween('payment_date', [$monthStart, $monthEnd])->sum('amount');
        $monthIncome  = (float) Income::whereBetween('date', [$monthStart, $monthEnd])->sum('amount');
        $monthExpense = (float) Expense::whereBetween('date', [$monthStart, $monthEnd])->sum('amount');

        // Live cash + bank position straight from the GL.
        $cashBankBalance = (float) LedgerAccount::where(function ($q) {
            $q->where('is_bank_account', true)->orWhere('code', 'CASH');
        })->sum('current_balance');

        // --- Rolling 12-month income vs expense (grouped, 3 queries) --------
        $rangeStart = $today->copy()->startOfMonth()->subMonths(11);

        $feeByMonth = FeeDeposit::selectRaw("DATE_FORMAT(payment_date,'%Y-%m') ym, SUM(amount) t")
            ->where('payment_date', '>=', $rangeStart)->groupBy('ym')->pluck('t', 'ym');
        $incomeByMonth = Income::selectRaw("DATE_FORMAT(date,'%Y-%m') ym, SUM(amount) t")
            ->where('date', '>=', $rangeStart)->groupBy('ym')->pluck('t', 'ym');
        $expenseByMonth = Expense::selectRaw("DATE_FORMAT(date,'%Y-%m') ym, SUM(amount) t")
            ->where('date', '>=', $rangeStart)->groupBy('ym')->pluck('t', 'ym');

        $chartLabels = [];
        $chartRevenue = [];
        $chartExpense = [];
        for ($i = 0; $i < 12; $i++) {
            $m  = $rangeStart->copy()->addMonths($i);
            $ym = $m->format('Y-m');
            $chartLabels[]  = $m->format('M y');
            $chartRevenue[] = round((float) ($feeByMonth[$ym] ?? 0) + (float) ($incomeByMonth[$ym] ?? 0), 2);
            $chartExpense[] = round((float) ($expenseByMonth[$ym] ?? 0), 2);
        }

        // --- Recent vouchers -----------------------------------------------
        $recentVouchers = JournalEntry::withCount('lines')
            ->orderByDesc('voucher_date')->orderByDesc('id')
            ->take(10)->get();

        $currency = config('school.currency_symbol', auth()->user()->school->currency_symbol ?? '₹');

        return view('school.accounts.dashboard', compact(
            'todayCollection',
            'monthFee',
            'monthIncome',
            'monthExpense',
            'cashBankBalance',
            'chartLabels',
            'chartRevenue',
            'chartExpense',
            'recentVouchers',
            'currency'
        ));
    }

    /**
     * In-app guide — explains how the school's accounting works (what auto-posts,
     * what the accountant does, how to hand books to the CA).
     */
    public function guide(): View
    {
        return view('school.accounts.guide');
    }
}

<?php

declare(strict_types=1);

namespace App\Apps\Tools\FinancialAnalytics\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Income;
use App\Models\Expense;
use App\Models\FeeDeposit;
use App\Models\StaffSalary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FAProfitLossController extends Controller
{
    public function index(Request $request)
    {
        $schoolId = auth()->user()->school_id;
        
        $startDate = $request->get('start_date', date('Y-m-01'));
        $endDate = $request->get('end_date', date('Y-m-t'));

        // 1. Operating Revenue (Fees) - Grouped by FeeGroup
        $feeDeposits = FeeDeposit::with('studentFee.feeGroup')
            ->where('school_id', $schoolId)
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->get();
            
        $feesGrouped = [];
        $totalFees = 0;
        foreach ($feeDeposits as $fee) {
            $groupName = $fee->studentFee->feeGroup->name ?? 'Uncategorized Fees';
            $feesGrouped[$groupName] = ($feesGrouped[$groupName] ?? 0) + $fee->amount;
            $totalFees += $fee->amount;
        }

        // 2. Other Operating Revenue (Income) - Grouped by IncomeHead
        $incomes = Income::with('incomeHead')
            ->where('school_id', $schoolId)
            ->whereBetween('date', [$startDate, $endDate])
            ->get();
            
        $incomesGrouped = [];
        $totalIncomes = 0;
        foreach ($incomes as $income) {
            $headName = $income->incomeHead->name ?? 'General Income';
            $incomesGrouped[$headName] = ($incomesGrouped[$headName] ?? 0) + $income->amount;
            $totalIncomes += $income->amount;
        }

        $totalRevenue = $totalFees + $totalIncomes;

        // 3. Operating Expenses - Grouped by ExpenseHead
        $expenses = Expense::with('expenseHead')
            ->where('school_id', $schoolId)
            ->whereBetween('date', [$startDate, $endDate])
            ->get();
            
        $expensesGrouped = [];
        $totalGeneralExpenses = 0;
        foreach ($expenses as $expense) {
            $headName = $expense->expenseHead->name ?? 'General Expense';
            $expensesGrouped[$headName] = ($expensesGrouped[$headName] ?? 0) + $expense->amount;
            $totalGeneralExpenses += $expense->amount;
        }

        // 4. Payroll Expenses (Staff Salaries)
        // Note: staff_salaries usually uses created_at. Adjust if there's a specific payment_date.
        $payrolls = StaffSalary::where('school_id', $schoolId)
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->get();
            
        $totalPayroll = $payrolls->sum(function($salary) {
            $basic = (float) ($salary->basic_salary ?? 0);
            $earnings = is_array($salary->earnings) ? array_sum($salary->earnings) : 0;
            $deductions = is_array($salary->deductions) ? array_sum($salary->deductions) : 0;
            return $basic + $earnings - $deductions;
        });

        $totalCost = $totalGeneralExpenses + $totalPayroll;
        $netProfit = $totalRevenue - $totalCost;

        return view('apps.financial_analytics.profit_loss', compact(
            'startDate',
            'endDate',
            'feesGrouped',
            'totalFees',
            'incomesGrouped',
            'totalIncomes',
            'totalRevenue',
            'expensesGrouped',
            'totalGeneralExpenses',
            'totalPayroll',
            'totalCost',
            'netProfit'
        ));
    }
}

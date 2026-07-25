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

class FADashboardController extends Controller
{
    public function index(Request $request)
    {
        $schoolId = auth()->user()->school_id;
        $year = $request->get('year', date('Y'));

        // 1. Total Fee Deposits (Revenue)
        $feeDeposits = FeeDeposit::where('school_id', $schoolId)
            ->whereYear('payment_date', $year)
            ->sum('amount');

        // 2. Total Other Income (Revenue)
        $otherIncome = Income::where('school_id', $schoolId)
            ->whereYear('date', $year)
            ->sum('amount');

        // 3. Total General Expenses (Cost)
        $generalExpenses = Expense::where('school_id', $schoolId)
            ->whereYear('date', $year)
            ->sum('amount');

        // 4. Total Payroll (Cost) - Assuming (basic + earnings - deductions)
        // Wait, staff_salaries might not have a dedicated date column, using created_at
        $payrolls = StaffSalary::where('school_id', $schoolId)
            ->whereYear('created_at', $year)
            ->get();
        
        $totalPayroll = $payrolls->sum(function($salary) {
            $basic = (float) ($salary->basic_salary ?? 0);
            $earnings = is_array($salary->earnings) ? array_sum($salary->earnings) : 0;
            $deductions = is_array($salary->deductions) ? array_sum($salary->deductions) : 0;
            return $basic + $earnings - $deductions;
        });

        // Calculations
        $totalRevenue = $feeDeposits + $otherIncome;
        $totalCost = $generalExpenses + $totalPayroll;
        $netProfit = $totalRevenue - $totalCost;
        $profitMargin = $totalRevenue > 0 ? round(($netProfit / $totalRevenue) * 100, 2) : 0;

        // Monthly Data for Charts
        $monthlyRevenue = array_fill(1, 12, 0);
        $monthlyCost = array_fill(1, 12, 0);

        // Fetch Monthly Fees
        $feesByMonth = FeeDeposit::select(DB::raw('MONTH(payment_date) as month'), DB::raw('SUM(amount) as total'))
            ->where('school_id', $schoolId)
            ->whereYear('payment_date', $year)
            ->groupBy('month')
            ->pluck('total', 'month');

        // Fetch Monthly Income
        $incomeByMonth = Income::select(DB::raw('MONTH(date) as month'), DB::raw('SUM(amount) as total'))
            ->where('school_id', $schoolId)
            ->whereYear('date', $year)
            ->groupBy('month')
            ->pluck('total', 'month');

        // Fetch Monthly Expenses
        $expenseByMonth = Expense::select(DB::raw('MONTH(date) as month'), DB::raw('SUM(amount) as total'))
            ->where('school_id', $schoolId)
            ->whereYear('date', $year)
            ->groupBy('month')
            ->pluck('total', 'month');

        // Map to arrays
        for ($i = 1; $i <= 12; $i++) {
            $monthlyRevenue[$i] = ($feesByMonth[$i] ?? 0) + ($incomeByMonth[$i] ?? 0);
            $monthlyCost[$i] = $expenseByMonth[$i] ?? 0;
            // Note: Payroll monthly grouping omitted for simplicity, can be added if requested
        }

        return view('apps.financial_analytics.dashboard', compact(
            'year',
            'feeDeposits',
            'otherIncome',
            'totalRevenue',
            'generalExpenses',
            'totalPayroll',
            'totalCost',
            'netProfit',
            'profitMargin',
            'monthlyRevenue',
            'monthlyCost'
        ));
    }


}

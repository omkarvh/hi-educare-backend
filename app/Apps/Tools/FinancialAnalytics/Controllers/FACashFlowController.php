<?php

declare(strict_types=1);

namespace App\Apps\Tools\FinancialAnalytics\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Income;
use App\Models\Expense;
use App\Models\FeeDeposit;
use App\Models\StaffSalary;
use Illuminate\Http\Request;
use Carbon\Carbon;

class FACashFlowController extends Controller
{
    public function index(Request $request)
    {
        $schoolId = auth()->user()->school_id;
        
        $startDate = $request->get('start_date', date('Y-m-01', strtotime('-5 months'))); // Default 6 months
        $endDate = $request->get('end_date', date('Y-m-t'));

        // Generate periods (Months)
        $start = Carbon::parse($startDate)->startOfMonth();
        $end = Carbon::parse($endDate)->endOfMonth();
        $periods = [];
        
        while ($start->lte($end)) {
            $periods[$start->format('Y-m')] = [
                'label' => $start->format('M Y'),
                'inflows' => ['fees' => 0, 'other' => 0],
                'outflows' => ['expenses' => 0, 'payroll' => 0]
            ];
            $start->addMonth();
        }

        // 1. Fetch Fees
        $fees = FeeDeposit::where('school_id', $schoolId)
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->get();
        foreach ($fees as $fee) {
            $month = Carbon::parse($fee->payment_date)->format('Y-m');
            if (isset($periods[$month])) {
                $periods[$month]['inflows']['fees'] += $fee->amount;
            }
        }

        // 2. Fetch Other Incomes
        $incomes = Income::where('school_id', $schoolId)
            ->whereBetween('date', [$startDate, $endDate])
            ->get();
        foreach ($incomes as $income) {
            $month = Carbon::parse($income->date)->format('Y-m');
            if (isset($periods[$month])) {
                $periods[$month]['inflows']['other'] += $income->amount;
            }
        }

        // 3. Fetch Expenses
        $expenses = Expense::where('school_id', $schoolId)
            ->whereBetween('date', [$startDate, $endDate])
            ->get();
        foreach ($expenses as $expense) {
            $month = Carbon::parse($expense->date)->format('Y-m');
            if (isset($periods[$month])) {
                $periods[$month]['outflows']['expenses'] += $expense->amount;
            }
        }

        // 4. Fetch Payrolls
        $payrolls = StaffSalary::where('school_id', $schoolId)
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->get();
        foreach ($payrolls as $salary) {
            $month = Carbon::parse($salary->created_at)->format('Y-m');
            if (isset($periods[$month])) {
                $basic = (float) ($salary->basic_salary ?? 0);
                $earnings = is_array($salary->earnings) ? array_sum($salary->earnings) : 0;
                $deductions = is_array($salary->deductions) ? array_sum($salary->deductions) : 0;
                $periods[$month]['outflows']['payroll'] += ($basic + $earnings - $deductions);
            }
        }

        // Calculate Totals per period
        foreach ($periods as $month => &$data) {
            $data['total_inflows'] = array_sum($data['inflows']);
            $data['total_outflows'] = array_sum($data['outflows']);
            $data['net_cash'] = $data['total_inflows'] - $data['total_outflows'];
        }
        unset($data);

        // Overall Totals
        $grandTotalInflows = array_sum(array_column($periods, 'total_inflows'));
        $grandTotalOutflows = array_sum(array_column($periods, 'total_outflows'));
        $grandNetCash = $grandTotalInflows - $grandTotalOutflows;

        return view('apps.financial_analytics.cash_flow', compact(
            'startDate',
            'endDate',
            'periods',
            'grandTotalInflows',
            'grandTotalOutflows',
            'grandNetCash'
        ));
    }
}

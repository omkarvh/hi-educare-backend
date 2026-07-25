<?php

declare(strict_types=1);

namespace App\Apps\Tools\FinancialAnalytics\Controllers;

use App\Http\Controllers\Controller;
use App\Models\FinancialYear;
use App\Scopes\SchoolScope;
use App\Services\Accounting\AccountingService;
use Illuminate\Http\Request;

/**
 * Trial Balance — the one statutory-grade report worth showing now. Reads the
 * GL via AccountingService, so Total Debit always equals Total Credit.
 */
class FATrialBalanceController extends Controller
{
    public function __construct(private AccountingService $accounting)
    {
    }

    public function index(Request $request)
    {
        $schoolId = auth()->user()->school_id;

        $financialYears = FinancialYear::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)
            ->orderByDesc('is_current')->orderByDesc('start_date')
            ->get();

        $fyId = $request->integer('fy') ?: optional($financialYears->firstWhere('is_current', true))->id
            ?? optional($financialYears->first())->id;

        $rows = $this->accounting->getTrialBalance($schoolId, $fyId);

        $totalDebit  = round($rows->sum('debit'), 2);
        $totalCredit = round($rows->sum('credit'), 2);

        $currency = auth()->user()->school->currency_symbol ?? '₹';

        return view('apps.financial_analytics.trial_balance', compact(
            'rows', 'totalDebit', 'totalCredit', 'financialYears', 'fyId', 'currency'
        ));
    }
}

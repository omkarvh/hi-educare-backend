<?php

namespace App\Http\Controllers\School\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AccountGroup;
use Illuminate\View\View;

class ChartOfAccountsController extends Controller
{
    /**
     * Read-only tree of the Chart of Accounts, grouped by the five natures.
     * (Editing of non-system ledgers comes in a later slice.)
     */
    public function index(): View
    {
        // Two-level hierarchy: root groups → child groups, each carrying ledgers.
        $roots = AccountGroup::with(['children.ledgerAccounts', 'ledgerAccounts'])
            ->whereNull('parent_id')
            ->orderByRaw("FIELD(nature,'asset','liability','equity','income','expense')")
            ->orderBy('sort_order')
            ->get();

        $natureLabels = [
            'asset'     => 'Assets',
            'liability' => 'Liabilities',
            'equity'    => 'Capital & Equity',
            'income'    => 'Income',
            'expense'   => 'Expenses',
        ];

        $currency = config('school.currency_symbol', auth()->user()->school->currency_symbol ?? '₹');

        return view('school.accounts.chart-of-accounts', compact('roots', 'natureLabels', 'currency'));
    }
}

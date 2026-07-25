<?php

namespace App\Http\Controllers\School\Accounting;

use App\Http\Controllers\Controller;
use App\Models\JournalEntryLine;
use App\Models\LedgerAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DayBookController extends Controller
{
    /**
     * Day Book / Cash Book — every journal line in a date range, chronological,
     * optionally filtered to a single ledger (e.g. Cash or a specific bank).
     */
    public function index(Request $request): View
    {
        $schoolId = auth()->user()->school_id;

        $from = $request->filled('from') ? Carbon::parse($request->from)->toDateString() : Carbon::today()->toDateString();
        $to   = $request->filled('to')   ? Carbon::parse($request->to)->toDateString()   : $from;
        $ledgerId = $request->integer('ledger_id') ?: null;

        $lines = JournalEntryLine::query()
            ->select('journal_entry_lines.*')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->where('journal_entries.school_id', $schoolId)
            ->whereBetween('journal_entries.voucher_date', [$from, $to])
            ->when($ledgerId, fn ($q) => $q->where('journal_entry_lines.ledger_account_id', $ledgerId))
            ->with(['journalEntry', 'ledgerAccount'])
            ->orderBy('journal_entries.voucher_date')
            ->orderBy('journal_entries.id')
            ->orderBy('journal_entry_lines.id')
            ->get();

        $totalDebit  = round((float) $lines->sum('debit_amount'), 2);
        $totalCredit = round((float) $lines->sum('credit_amount'), 2);

        // Ledger options for the filter dropdown.
        $ledgers = LedgerAccount::orderBy('name')->get(['id', 'name', 'code']);

        $currency = config('school.currency_symbol', auth()->user()->school->currency_symbol ?? '₹');

        return view('school.accounts.day-book', compact(
            'lines',
            'from',
            'to',
            'ledgerId',
            'ledgers',
            'totalDebit',
            'totalCredit',
            'currency'
        ));
    }
}

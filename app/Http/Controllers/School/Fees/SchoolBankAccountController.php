<?php

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\SchoolBankAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;

class SchoolBankAccountController extends Controller
{
    public function index()
    {
        $accounts = SchoolBankAccount::where('school_id', auth()->user()->school_id)
            ->withCount(['feeDeposits', 'incomes', 'expenses'])
            ->addSelect([
                'calculated_balance' => DB::table('school_bank_accounts as sba2')
                    ->selectRaw('
                    sba2.opening_balance
                    + COALESCE((SELECT SUM(fd.amount) FROM fee_deposits fd WHERE fd.school_bank_account_id = sba2.id AND fd.deleted_at IS NULL), 0)
                    + COALESCE((SELECT SUM(i.amount) FROM incomes i WHERE i.school_bank_account_id = sba2.id), 0)
                    - COALESCE((SELECT SUM(e.amount) FROM expenses e WHERE e.school_bank_account_id = sba2.id), 0)
                ')
                    ->whereColumn('sba2.id', 'school_bank_accounts.id')
                    ->limit(1)
            ])
            ->get();

        // Set current_balance from the computed subquery
        foreach ($accounts as $account) {
            $account->current_balance = $account->calculated_balance ?? $account->opening_balance;
        }

        return view('school.fees.bank-accounts.index', compact('accounts'));
    }

    public function ledger(Request $request, $id)
    {
        $account = SchoolBankAccount::where('school_id', auth()->user()->school_id)->findOrFail($id);

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // Summary Calculations (DB Level)
        $creditQuery = DB::table('fee_deposits')
            ->where('school_bank_account_id', $id)
            ->whereNull('deleted_at')
            ->selectRaw('SUM(amount) as total')
            ->unionAll(
                DB::table('incomes')
                    ->where('school_bank_account_id', $id)
                    ->selectRaw('SUM(amount) as total')
            );

        if ($startDate && $endDate) {
            // We'll calculate summaries for the filtered period specifically for the cards
            // But usually, net balance is all-time.
        }

        $totalCredit = DB::table('fee_deposits')->where('school_bank_account_id', $id)->whereNull('deleted_at');
        $incomeCredit = DB::table('incomes')->where('school_bank_account_id', $id);

        if ($startDate) {
            $totalCredit->whereDate('payment_date', '>=', $startDate);
            $incomeCredit->whereDate('date', '>=', $startDate);
        }
        if ($endDate) {
            $totalCredit->whereDate('payment_date', '<=', $endDate);
            $incomeCredit->whereDate('date', '<=', $endDate);
        }
        $totalCredit = $totalCredit->sum('amount') + $incomeCredit->sum('amount');

        $totalDebit = DB::table('expenses')->where('school_bank_account_id', $id);
        $reversalDebit = DB::table('fee_deposits')->where('school_bank_account_id', $id)->whereNotNull('deleted_at');

        if ($startDate) {
            $totalDebit->whereDate('date', '>=', $startDate);
            $reversalDebit->whereDate('deleted_at', '>=', $startDate);
        }
        if ($endDate) {
            $totalDebit->whereDate('date', '<=', $endDate);
            $reversalDebit->whereDate('deleted_at', '<=', $endDate);
        }
        $totalDebit = $totalDebit->sum('amount') + $reversalDebit->sum('amount');

        $currentBalance = $account->opening_balance
            + DB::table('fee_deposits')->where('school_bank_account_id', $id)->whereNull('deleted_at')->sum('amount')
            + DB::table('incomes')->where('school_bank_account_id', $id)->sum('amount')
            - DB::table('expenses')->where('school_bank_account_id', $id)->sum('amount');

        if ($request->has('export')) {
            return $this->exportLedger($account, $totalCredit, $totalDebit, $startDate, $endDate);
        }

        return view('school.fees.bank-accounts.ledger', compact('account', 'totalCredit', 'totalDebit', 'currentBalance', 'startDate', 'endDate'));
    }

    public function ledgerData(Request $request, $id)
    {
        $query = $this->getLedgerQuery($id, $request->input('start_date'), $request->input('end_date'));

        return DataTables::of(DB::table(DB::query()->fromSub($query, 'ledger')))
            ->editColumn('date', fn($row) => Carbon::parse($row->date)->format('d M Y, h:i A'))
            ->addColumn('type_badge', function ($row) {
                $badges = [
                    'Fee Collection' => 'success',
                    'Income' => 'primary',
                    'Expense' => 'danger',
                    'Fee Reversal' => 'warning'
                ];
                $type = $row->type == 'Fee Collection' ? 'Fee' : ($row->type == 'Fee Reversal' ? 'Reversal' : $row->type);
                return '<span class="badge badge-' . ($badges[$row->type] ?? 'secondary') . '">' . $type . '</span>';
            })
            ->editColumn('credit', fn($row) => $row->credit > 0 ? '+' . number_format($row->credit, 2) : '-')
            ->editColumn('debit', fn($row) => $row->debit > 0 ? '-' . number_format($row->debit, 2) : '-')
            ->rawColumns(['type_badge'])
            ->make(true);
    }

    private function getLedgerQuery($accountId, $startDate = null, $endDate = null)
    {
        // 1. Fee Deposits
        $deposits = DB::table('fee_deposits')
            ->join('student_fees', 'fee_deposits.student_fee_id', '=', 'student_fees.id')
            ->join('students', 'student_fees.student_id', '=', 'students.id')
            ->where('fee_deposits.school_bank_account_id', $accountId)
            ->whereNull('fee_deposits.deleted_at')
            ->select(
                'fee_deposits.payment_date as date',
                DB::raw("'Fee Collection' as type"),
                // CONCAT returns NULL if ANY argument is NULL (e.g. students without a
                // last_name), which rendered blank descriptions. CONCAT_WS skips NULLs.
                DB::raw("CONCAT('Receipt #', fee_deposits.receipt_no, ' - ', CONCAT_WS(' ', students.first_name, students.last_name)) as description"),
                'fee_deposits.amount as credit',
                DB::raw('0 as debit')
            );

        // 2. Fee Reversals
        $reversals = DB::table('fee_deposits')
            ->where('fee_deposits.school_bank_account_id', $accountId)
            ->whereNotNull('fee_deposits.deleted_at')
            ->select(
                'fee_deposits.deleted_at as date',
                DB::raw("'Fee Reversal' as type"),
                DB::raw("CONCAT('Reversal of Receipt #', fee_deposits.receipt_no) as description"),
                DB::raw('0 as credit'),
                'fee_deposits.amount as debit'
            );

        // 3. Incomes
        $incomes = DB::table('incomes')
            ->join('income_heads', 'incomes.income_head_id', '=', 'income_heads.id')
            ->where('incomes.school_bank_account_id', $accountId)
            ->select(
                'incomes.date',
                DB::raw("'Income' as type"),
                DB::raw("CONCAT(incomes.name, ' (', income_heads.name, ')') as description"),
                'incomes.amount as credit',
                DB::raw('0 as debit')
            );

        // 4. Expenses
        $expenses = DB::table('expenses')
            ->join('expense_heads', 'expenses.expense_head_id', '=', 'expense_heads.id')
            ->where('expenses.school_bank_account_id', $accountId)
            ->select(
                'expenses.date',
                DB::raw("'Expense' as type"),
                DB::raw("CONCAT(expenses.name, ' (', expense_heads.name, ')') as description"),
                DB::raw('0 as credit'),
                'expenses.amount as debit'
            );

        if ($startDate) {
            $deposits->where('fee_deposits.payment_date', '>=', $startDate);
            $reversals->where('fee_deposits.deleted_at', '>=', $startDate);
            $incomes->where('incomes.date', '>=', $startDate);
            $expenses->where('expenses.date', '>=', $startDate);
        }
        if ($endDate) {
            $deposits->where('fee_deposits.payment_date', '<=', $endDate);
            $reversals->where('fee_deposits.deleted_at', '<=', $endDate);
            $incomes->where('incomes.date', '<=', $endDate);
            $expenses->where('expenses.date', '<=', $endDate);
        }

        return $deposits->union($reversals)->union($incomes)->union($expenses)->orderBy('date', 'desc');
    }

    private function exportLedger($account, $totalCredit, $totalDebit, $startDate, $endDate)
    {
        $fileName = 'ledger_' . Str::slug($account->account_name) . '_' . date('Y-m-d_H-i') . '.csv';
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function () use ($account, $totalCredit, $totalDebit, $startDate, $endDate) {
            $file = fopen('php://output', 'w');

            // Info Header
            fputcsv($file, ['Bank Account Ledger: ' . $account->display_name]);
            if ($startDate || $endDate) {
                fputcsv($file, ['Period: ' . ($startDate ?? 'Start') . ' to ' . ($endDate ?? 'Now')]);
            }
            fputcsv($file, []); // Blank line

            // Summary
            fputcsv($file, ['Summary']);
            fputcsv($file, ['Opening Balance', $account->opening_balance]);
            fputcsv($file, ['Total Credit', $totalCredit]);
            fputcsv($file, ['Total Debit', $totalDebit]);

            // Recalculate global balance for summary
            $currentBalance = $account->opening_balance
                + DB::table('fee_deposits')->where('school_bank_account_id', $account->id)->whereNull('deleted_at')->sum('amount')
                + DB::table('incomes')->where('school_bank_account_id', $account->id)->sum('amount')
                - DB::table('expenses')->where('school_bank_account_id', $account->id)->sum('amount');

            fputcsv($file, ['Current Balance', $currentBalance]);
            fputcsv($file, []);

            // Table Header
            fputcsv($file, ['Date', 'Type', 'Description', 'Credit', 'Debit']);

            $query = $this->getLedgerQuery($account->id, $startDate, $endDate);

            // Chunk the results to avoid memory issues
            $query->chunk(500, function ($rows) use ($file) {
                foreach ($rows as $row) {
                    fputcsv($file, [
                        Carbon::parse($row->date)->format('Y-m-d H:i'),
                        $row->type,
                        $row->description,
                        $row->credit > 0 ? $row->credit : '',
                        $row->debit > 0 ? $row->debit : ''
                    ]);
                }
            });

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function store(Request $request)
    {
        $request->validate([
            'account_name' => 'required|string|max:255',
            'account_type' => 'required|in:bank,cash',
            'opening_balance' => 'required|numeric|min:0',
            // Bank specific fields required only if type is bank
            'account_number' => 'nullable|required_if:account_type,bank|string|max:50',
            'bank_name' => 'nullable|required_if:account_type,bank|string|max:255',
        ]);

        $data = $request->only(['account_name', 'account_type', 'opening_balance', 'account_number', 'bank_name', 'branch_name', 'ifsc_code']);
        $data['school_id'] = auth()->user()->school_id;
        $data['current_balance'] = $request->opening_balance;

        $account = SchoolBankAccount::create($data);

        // Provision ledger account automatically
        $groupName = $account->account_type === 'cash' ? 'Cash-in-Hand' : 'Bank Accounts';
        $group = \App\Models\AccountGroup::where('school_id', $account->school_id)
                     ->where('name', $groupName)->first();
                     
        if ($group) {
            \App\Models\LedgerAccount::withoutGlobalScope(\App\Scopes\SchoolScope::class)->create([
                'school_id'              => $account->school_id,
                'account_group_id'       => $group->id,
                'name'                   => $account->display_name,
                'nature'                 => 'asset',
                'is_system'              => true,
                'is_bank_account'        => true,
                'school_bank_account_id' => $account->id,
                'opening_balance'        => $account->opening_balance,
                'current_balance'        => $account->opening_balance,
            ]);
        }

        return redirect()->back()->with('success', 'Bank Account added successfully.');
    }

    public function update(Request $request, $id)
    {
        $account = SchoolBankAccount::where('school_id', auth()->user()->school_id)->findOrFail($id);

        $request->validate([
            'account_name' => 'required|string|max:255',
            'account_type' => 'required|in:bank,cash',
            // 'opening_balance' => 'required|numeric|min:0', // Usually opening balance shouldn't be edited easily after transactions
            'account_number' => 'nullable|required_if:account_type,bank|string|max:50',
            'bank_name' => 'nullable|required_if:account_type,bank|string|max:255',
        ]);

        $account->update($request->except(['opening_balance', 'current_balance'])); // Protect balances

        // Sync the name to the LedgerAccount
        $ledger = \App\Models\LedgerAccount::withoutGlobalScope(\App\Scopes\SchoolScope::class)
            ->where('school_bank_account_id', $account->id)
            ->first();
            
        if ($ledger) {
            $ledger->update(['name' => $account->display_name]);
        }

        return redirect()->back()->with('success', 'Bank Account updated successfully.');
    }

    public function destroy($id)
    {
        $account = SchoolBankAccount::where('school_id', auth()->user()->school_id)->findOrFail($id);

        // Safe-delete: block if account has any transactions
        $hasTransactions = $account->feeDeposits()->exists()
            || $account->incomes()->exists()
            || $account->expenses()->exists();

        if ($hasTransactions) {
            return redirect()->back()->with('error', 'Cannot delete this account because it has transaction records. Remove all linked incomes, expenses, and fee deposits first.');
        }

        $account->delete();

        return redirect()->back()->with('success', 'Bank Account deleted successfully.');
    }
}

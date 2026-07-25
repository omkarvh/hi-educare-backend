<?php

namespace App\Http\Controllers\School\Accounts;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseHead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\SchoolBankAccount;

class ExpenseController extends Controller
{
    public function index()
    {
        $expenses = Expense::with('expenseHead')->latest()->get();
        return view('school.accounts.expenses.index', compact('expenses'));
    }

    public function create()
    {
        $expenseHeads = ExpenseHead::all();
        $bankAccounts = SchoolBankAccount::where('school_id', auth()->user()->school_id)->get();
        return view('school.accounts.expenses.create', compact('expenseHeads', 'bankAccounts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'expense_head_id' => 'required|exists:expense_heads,id',
            'name' => 'required|string|max:255',
            'date' => 'required|date',
            'amount' => 'required|numeric|min:0',
            'school_bank_account_id' => 'nullable|exists:school_bank_accounts,id',
            'invoice_number' => 'nullable|string|max:255',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'description' => 'nullable|string',
        ]);

        if ($request->hasFile('attachment')) {
            $validated['attachment'] = $request->file('attachment')->store('expense_attachments', 'public');
        }

        // Wrapped so the auto-posted journal entry (ExpenseObserver) commits
        // atomically with the expense record.
        DB::transaction(fn () => Expense::create($validated));

        return redirect()->route('school.accounts.expenses.index')->with('success', 'Expense recorded successfully.');
    }

    public function show(Expense $expense)
    {
        return view('school.accounts.expenses.show', compact('expense'));
    }

    public function edit(Expense $expense)
    {
        $expenseHeads = ExpenseHead::all();
        $bankAccounts = SchoolBankAccount::where('school_id', auth()->user()->school_id)->get();
        return view('school.accounts.expenses.edit', compact('expense', 'expenseHeads', 'bankAccounts'));
    }

    public function update(Request $request, Expense $expense)
    {
        $validated = $request->validate([
            'expense_head_id' => 'required|exists:expense_heads,id',
            'name' => 'required|string|max:255',
            'date' => 'required|date',
            'amount' => 'required|numeric|min:0',
            'school_bank_account_id' => 'nullable|exists:school_bank_accounts,id',
            'invoice_number' => 'nullable|string|max:255',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'description' => 'nullable|string',
        ]);

        if ($request->hasFile('attachment')) {
            if ($expense->attachment) {
                Storage::disk('public')->delete($expense->attachment);
            }
            $validated['attachment'] = $request->file('attachment')->store('expense_attachments', 'public');
        }

        DB::transaction(fn () => $expense->update($validated));

        return redirect()->route('school.accounts.expenses.index')->with('success', 'Expense updated successfully.');
    }

    public function destroy(Expense $expense)
    {
        if ($expense->attachment) {
            Storage::disk('public')->delete($expense->attachment);
        }
        DB::transaction(fn () => $expense->delete());
        return redirect()->route('school.accounts.expenses.index')->with('success', 'Expense deleted successfully.');
    }
}
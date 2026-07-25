<?php

namespace App\Http\Controllers\School\Accounts;

use App\Http\Controllers\Controller;
use App\Models\Income;
use App\Models\IncomeHead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\SchoolBankAccount;

class IncomeController extends Controller
{
    public function index()
    {
        $incomes = Income::with('incomeHead')->latest()->get();
        return view('school.accounts.incomes.index', compact('incomes'));
    }

    public function create()
    {
        $incomeHeads = IncomeHead::all();
        $bankAccounts = SchoolBankAccount::where('school_id', auth()->user()->school_id)->get();
        return view('school.accounts.incomes.create', compact('incomeHeads', 'bankAccounts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'income_head_id' => 'required|exists:income_heads,id',
            'name' => 'required|string|max:255',
            'date' => 'required|date',
            'amount' => 'required|numeric|min:0',
            'school_bank_account_id' => 'nullable|exists:school_bank_accounts,id',
            'invoice_number' => 'nullable|string|max:255',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'description' => 'nullable|string',
        ]);

        if ($request->hasFile('attachment')) {
            $validated['attachment'] = $request->file('attachment')->store('income_attachments', 'public');
        }

        // Wrapped so the auto-posted journal entry (IncomeObserver) commits
        // atomically with the income record.
        DB::transaction(fn () => Income::create($validated));

        return redirect()->route('school.accounts.incomes.index')->with('success', 'Income recorded successfully.');
    }

    public function show(Income $income)
    {
        return view('school.accounts.incomes.show', compact('income'));
    }

    public function edit(Income $income)
    {
        $incomeHeads = IncomeHead::all();
        $bankAccounts = SchoolBankAccount::where('school_id', auth()->user()->school_id)->get();
        return view('school.accounts.incomes.edit', compact('income', 'incomeHeads', 'bankAccounts'));
    }

    public function update(Request $request, Income $income)
    {
        $validated = $request->validate([
            'income_head_id' => 'required|exists:income_heads,id',
            'name' => 'required|string|max:255',
            'date' => 'required|date',
            'amount' => 'required|numeric|min:0',
            'school_bank_account_id' => 'nullable|exists:school_bank_accounts,id',
            'invoice_number' => 'nullable|string|max:255',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'description' => 'nullable|string',
        ]);

        if ($request->hasFile('attachment')) {
            // Delete old file if it exists
            if ($income->attachment) {
                Storage::disk('public')->delete($income->attachment);
            }
            $validated['attachment'] = $request->file('attachment')->store('income_attachments', 'public');
        }

        DB::transaction(fn () => $income->update($validated));

        return redirect()->route('school.accounts.incomes.index')->with('success', 'Income updated successfully.');
    }

    public function destroy(Income $income)
    {
        if ($income->attachment) {
            Storage::disk('public')->delete($income->attachment);
        }
        DB::transaction(fn () => $income->delete());
        return redirect()->route('school.accounts.incomes.index')->with('success', 'Income deleted successfully.');
    }
}
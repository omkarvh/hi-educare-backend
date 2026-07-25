<?php

namespace App\Http\Controllers\School\Accounts;

use App\Http\Controllers\Controller;
use App\Models\ExpenseHead;
use Illuminate\Http\Request;

class ExpenseHeadController extends Controller
{
    public function index()
    {
        $expenseHeads = ExpenseHead::latest()->get();
        return view('school.accounts.expense-heads.index', compact('expenseHeads'));
    }

    public function create()
    {
        return view('school.accounts.expense-heads.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        ExpenseHead::create($validated);

        return redirect()->route('school.accounts.expense-heads.index')->with('success', 'Expense Head created successfully.');
    }

    public function edit(ExpenseHead $expenseHead)
    {
        return view('school.accounts.expense-heads.edit', compact('expenseHead'));
    }

    public function update(Request $request, ExpenseHead $expenseHead)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $expenseHead->update($validated);

        return redirect()->route('school.accounts.expense-heads.index')->with('success', 'Expense Head updated successfully.');
    }

    public function destroy(ExpenseHead $expenseHead)
    {
        if ($expenseHead->expenses()->count() > 0) {
            return redirect()->back()->with('error', 'Cannot delete this head because it has expense records associated with it.');
        }

        $expenseHead->delete();

        return redirect()->route('school.accounts.expense-heads.index')->with('success', 'Expense Head deleted successfully.');
    }
}
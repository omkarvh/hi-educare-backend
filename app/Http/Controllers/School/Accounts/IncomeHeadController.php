<?php

namespace App\Http\Controllers\School\Accounts;

use App\Http\Controllers\Controller;
use App\Models\IncomeHead;
use Illuminate\Http\Request;

class IncomeHeadController extends Controller
{
    public function index()
    {
        $incomeHeads = IncomeHead::latest()->get();
        return view('school.accounts.income-heads.index', compact('incomeHeads'));
    }

    public function create()
    {
        return view('school.accounts.income-heads.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        IncomeHead::create($validated);

        return redirect()->route('school.accounts.income-heads.index')->with('success', 'Income Head created successfully.');
    }

    public function edit(IncomeHead $incomeHead)
    {
        return view('school.accounts.income-heads.edit', compact('incomeHead'));
    }

    public function update(Request $request, IncomeHead $incomeHead)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
        ]);

        $incomeHead->update($validated);

        return redirect()->route('school.accounts.income-heads.index')->with('success', 'Income Head updated successfully.');
    }

    public function destroy(IncomeHead $incomeHead)
    {
        // Optional: Add a check to prevent deletion if it has associated incomes
        if ($incomeHead->incomes()->count() > 0) {
            return redirect()->back()->with('error', 'Cannot delete this head because it has income records associated with it.');
        }
        
        $incomeHead->delete();
        
        return redirect()->route('school.accounts.income-heads.index')->with('success', 'Income Head deleted successfully.');
    }
}
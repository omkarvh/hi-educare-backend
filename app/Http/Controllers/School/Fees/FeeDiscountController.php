<?php

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\FeeDiscount;
use Illuminate\Http\Request;

class FeeDiscountController extends Controller
{
    public function index()
    {
        $discounts = FeeDiscount::latest()->get();
        return view('school.fees.discounts.index', compact('discounts'));
    }

    public function create()
    {
        return view('school.fees.discounts.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'discount_code' => 'required|string|max:50|unique:fee_discounts,discount_code,NULL,id,school_id,' . auth()->user()->school_id,
            'type' => 'required|in:fixed,percentage',
            'amount' => 'required|numeric|min:0',
        ]);
        FeeDiscount::create($request->only('name', 'discount_code', 'type', 'amount', 'description'));
        return redirect()->route('school.fee-discounts.index')->with('success', 'Discount created successfully.');
    }

    public function edit(FeeDiscount $feeDiscount)
    {
        return view('school.fees.discounts.edit', compact('feeDiscount'));
    }

    public function update(Request $request, FeeDiscount $feeDiscount)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'discount_code' => 'required|string|max:50|unique:fee_discounts,discount_code,' . $feeDiscount->id . ',id,school_id,' . auth()->user()->school_id,
            'type' => 'required|in:fixed,percentage',
            'amount' => 'required|numeric|min:0',
        ]);
        $feeDiscount->update($request->only('name', 'discount_code', 'type', 'amount', 'description'));
        return redirect()->route('school.fee-discounts.index')->with('success', 'Discount updated successfully.');
    }

    public function destroy(FeeDiscount $feeDiscount)
    {
        // Safe-delete: prevent deletion if applied to any student fees
        $usageCount = $feeDiscount->studentFees()->count();
        if ($usageCount > 0) {
            return redirect()->route('school.fee-discounts.index')
                ->with('error', "Cannot delete \"{$feeDiscount->name}\" — it is applied to {$usageCount} student fee record(s). Remove those assignments first.");
        }

        $feeDiscount->delete();
        return redirect()->route('school.fee-discounts.index')->with('success', 'Discount deleted successfully.');
    }
}
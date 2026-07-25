<?php

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\FeeType;
use Illuminate\Http\Request;

class FeeTypeController extends Controller
{
    public function index()
    {
        $feeTypes = FeeType::latest()->get();
        return view('school.fees.fee-types.index', compact('feeTypes'));
    }

    public function create()
    {
        return view('school.fees.fee-types.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'fee_code' => 'nullable|string|max:50',
            'description' => 'nullable|string',
        ]);
        FeeType::create($request->only('name', 'fee_code', 'description'));
        return redirect()->route('school.fee-types.index')->with('success', 'Fee Type created successfully.');
    }

    public function edit(FeeType $feeType)
    {
        return view('school.fees.fee-types.edit', compact('feeType'));
    }

    public function update(Request $request, FeeType $feeType)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'fee_code' => 'nullable|string|max:50',
            'description' => 'nullable|string',
        ]);
        $feeType->update($request->only('name', 'fee_code', 'description'));
        return redirect()->route('school.fee-types.index')->with('success', 'Fee Type updated successfully.');
    }

    public function destroy(FeeType $feeType)
    {
        // 1. Safe-delete: prevent deletion if linked to any fee groups
        $groupCount = $feeType->feeGroups()->count();
        if ($groupCount > 0) {
            return redirect()->route('school.fee-types.index')
                ->with('error', "Cannot delete \"{$feeType->name}\" — it is used in {$groupCount} fee group(s). Remove it from those groups first.");
        }

        // 2. Deep-delete: prevent deletion if students have this type in their records
        $studentItemCount = \App\Models\StudentFeeItem::where('fee_type_id', $feeType->id)->count();
        if ($studentItemCount > 0) {
            return redirect()->route('school.fee-types.index')
                ->with('error', "CRITICAL SAFETY: Cannot delete \"{$feeType->name}\". It is currently found in {$studentItemCount} student fee record(s). Deleting this would break administrative financial reports.");
        }

        $feeType->delete();
        return redirect()->route('school.fee-types.index')->with('success', 'Fee Type deleted successfully.');
    }
}
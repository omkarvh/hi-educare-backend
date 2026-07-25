<?php

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\FeeGroup;
use App\Models\FeeType;
use Illuminate\Http\Request;

class FeeGroupController extends Controller
{
    public function index()
    {
        $feeGroups = FeeGroup::with('feeTypes')->latest()->get();
        return view('school.fees.fee-groups.index', compact('feeGroups'));
    }

    public function create()
    {
        $feeTypes = FeeType::all();
        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();
        return view('school.fees.fee-groups.create', compact('feeTypes', 'currentSession'));
    }

    public function clone(FeeGroup $feeGroup)
    {
        $feeTypes = FeeType::all();
        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();
        $feeGroup->load('feeTypes');
        $cloneFeeGroup = $feeGroup;
        return view('school.fees.fee-groups.create', compact('feeTypes', 'currentSession', 'cloneFeeGroup'));
    }

public function store(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'fees' => 'required|array',
        'fees.*.fee_type_id' => 'required|exists:fee_types,id',
        'fees.*.amount' => 'required|numeric|min:0',
        'fees.*.due_date' => 'required|date',
        'fees.*.demand_date' => 'nullable|date',
        'fees.*.fine_type' => 'required|string',
        'fees.*.fine_amount' => 'nullable|numeric|min:0',
    ]);

    $feeGroup = FeeGroup::create($request->only('name', 'description'));

    $feesToSync = [];
    foreach ($request->fees as $fee) {
        $feesToSync[$fee['fee_type_id']] = [
            'amount' => $fee['amount'],
            'due_date' => $fee['due_date'],
            'demand_date' => $fee['demand_date'] ?? null,
            'fine_type' => $fee['fine_type'],
            'fine_amount' => $fee['fine_amount'] ?? 0,
        ];
    }
    $feeGroup->feeTypes()->sync($feesToSync);

    return redirect()->route('school.fee-groups.index')->with('success', 'Fee Group created successfully.');
}

    public function edit(FeeGroup $feeGroup)
    {
        // Data Integrity Lock: Prevent editing if students are already assigned
        $studentFeeCount = \App\Models\StudentFee::where('fee_group_id', $feeGroup->id)->count();
        if ($studentFeeCount > 0) {
            return redirect()->route('school.fee-groups.index')
                ->with('error', "Cannot edit \"{$feeGroup->name}\" — {$studentFeeCount} student(s) are already assigned to this group. To maintain accounting integrity, assigned fee structures are strictly locked.");
        }

        $feeTypes = FeeType::all();
        // Load the existing fee types with their pivot data for the form
        $feeGroup->load('feeTypes');
        return view('school.fees.fee-groups.edit', compact('feeGroup', 'feeTypes'));
    }

public function update(Request $request, FeeGroup $feeGroup)
{
    // Data Integrity Lock: Double-check on POST request
    $studentFeeCount = \App\Models\StudentFee::where('fee_group_id', $feeGroup->id)->count();
    if ($studentFeeCount > 0) {
        return redirect()->route('school.fee-groups.index')
            ->with('error', "Update blocked. \"{$feeGroup->name}\" is actively assigned to students.");
    }
    $request->validate([
        'name' => 'required|string|max:255',
        'fees' => 'required|array',
        'fees.*.fee_type_id' => 'required|exists:fee_types,id',
        'fees.*.amount' => 'required|numeric|min:0',
        'fees.*.due_date' => 'required|date',
        'fees.*.demand_date' => 'nullable|date',
        'fees.*.fine_type' => 'required|string',
        'fees.*.fine_amount' => 'nullable|numeric|min:0',
    ]);

    $feeGroup->update($request->only('name', 'description'));

    $feesToSync = [];
    foreach ($request->fees as $fee) {
        if (!empty($fee['fee_type_id']) && !empty($fee['amount'])) {
            $feesToSync[$fee['fee_type_id']] = [
                'amount' => $fee['amount'],
                'due_date' => $fee['due_date'],
                'demand_date' => $fee['demand_date'] ?? null,
                'fine_type' => $fee['fine_type'],
                'fine_amount' => $fee['fine_amount'] ?? 0,
            ];
        }
    }
    $feeGroup->feeTypes()->sync($feesToSync);

    return redirect()->route('school.fee-groups.index')->with('success', 'Fee Group updated successfully.');
}

    public function destroy(FeeGroup $feeGroup)
    {
        // Safe-delete: prevent deletion if students have fees assigned under this group
        $studentFeeCount = \App\Models\StudentFee::where('fee_group_id', $feeGroup->id)->count();
        if ($studentFeeCount > 0) {
            return redirect()->route('school.fee-groups.index')
                ->with('error', "Cannot delete \"{$feeGroup->name}\" — {$studentFeeCount} student(s) have fees assigned under this group. Unassign fees first.");
        }

        $feeGroup->feeTypes()->detach();
        $feeGroup->delete();
        return redirect()->route('school.fee-groups.index')->with('success', 'Fee Group deleted successfully.');
    }
}
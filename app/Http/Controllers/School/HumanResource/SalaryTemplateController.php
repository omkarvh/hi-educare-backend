<?php

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\SalaryTemplate;
use Illuminate\Http\Request;

class SalaryTemplateController extends Controller
{
    /**
     * Display a listing of the salary templates.
     */
    public function index()
    {
        $templates = SalaryTemplate::latest()->get();
        return view('school.human-resource.salary-templates.index', compact('templates'));
    }

    /**
     * Show the form for creating a new salary template.
     */
    public function create()
    {
        return view('school.human-resource.salary-templates.create');
    }

    /**
     * Store a newly created salary template in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'basic_salary' => 'required|numeric|min:0',
            'earnings.*.name' => 'nullable|string',
            'earnings.*.amount' => 'nullable|numeric|min:0',
            'deductions.*.name' => 'nullable|string',
            'deductions.*.amount' => 'nullable|numeric|min:0',
            'enable_pf' => 'boolean',
            'pf_rate_percentage' => 'required_if:enable_pf,1|numeric|min:0|max:100',
            'enable_esi' => 'boolean',
            'esi_rate_percentage' => 'required_if:enable_esi,1|numeric|min:0|max:100',
            'enable_pt' => 'boolean',
            'pt_state' => 'required_if:enable_pt,1|string',
            'pt_amount' => 'nullable|numeric|min:0',
            'enable_tds' => 'boolean',
            'tds_deduction_amount' => 'required_if:enable_tds,1|numeric|min:0',
        ]);

        $earningsData = [];
        if ($request->has('earnings')) {
            foreach ($request->earnings as $earning) {
                if (!empty($earning['name'])) {
                    $earningsData[$earning['name']] = $earning['amount'] ?? 0;
                }
            }
        }

        $deductionsData = [];
        if ($request->has('deductions')) {
            foreach ($request->deductions as $deduction) {
                if (!empty($deduction['name'])) {
                    $deductionsData[$deduction['name']] = $deduction['amount'] ?? 0;
                }
            }
        }

        SalaryTemplate::create([
            'name' => $request->name,
            'basic_salary' => $request->basic_salary,
            'earnings' => $earningsData,
            'deductions' => $deductionsData,
            'enable_pf' => $request->has('enable_pf'),
            'pf_rate_percentage' => $request->pf_rate_percentage ?? 12.00,
            'enable_esi' => $request->has('enable_esi'),
            'esi_rate_percentage' => $request->esi_rate_percentage ?? 0.75,
            'enable_pt' => $request->has('enable_pt'),
            'pt_state' => $request->pt_state ?? 'Maharashtra',
            'pt_amount' => $request->pt_amount ?? 0.00,
            'enable_tds' => $request->has('enable_tds'),
            'tds_deduction_amount' => $request->tds_deduction_amount ?? 0.00,
        ]);

        return redirect()->route('school.salary-templates.index')->with('success', 'Salary template created successfully.');
    }

    /**
     * Show the form for editing the specified salary template.
     */
    public function edit(SalaryTemplate $salaryTemplate)
    {
        return view('school.human-resource.salary-templates.edit', compact('salaryTemplate'));
    }

    /**
     * Update the specified salary template in storage.
     */
    public function update(Request $request, SalaryTemplate $salaryTemplate)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'basic_salary' => 'required|numeric|min:0',
            'earnings.*.name' => 'nullable|string',
            'earnings.*.amount' => 'nullable|numeric|min:0',
            'deductions.*.name' => 'nullable|string',
            'deductions.*.amount' => 'nullable|numeric|min:0',
            'enable_pf' => 'boolean',
            'pf_rate_percentage' => 'required_if:enable_pf,1|numeric|min:0|max:100',
            'enable_esi' => 'boolean',
            'esi_rate_percentage' => 'required_if:enable_esi,1|numeric|min:0|max:100',
            'enable_pt' => 'boolean',
            'pt_state' => 'required_if:enable_pt,1|string',
            'pt_amount' => 'nullable|numeric|min:0',
            'enable_tds' => 'boolean',
            'tds_deduction_amount' => 'required_if:enable_tds,1|numeric|min:0',
        ]);

        $earningsData = [];
        if ($request->has('earnings')) {
            foreach ($request->earnings as $earning) {
                if (!empty($earning['name'])) {
                    $earningsData[$earning['name']] = $earning['amount'] ?? 0;
                }
            }
        }

        $deductionsData = [];
        if ($request->has('deductions')) {
            foreach ($request->deductions as $deduction) {
                if (!empty($deduction['name'])) {
                    $deductionsData[$deduction['name']] = $deduction['amount'] ?? 0;
                }
            }
        }

        $salaryTemplate->update([
            'name' => $request->name,
            'basic_salary' => $request->basic_salary,
            'earnings' => $earningsData,
            'deductions' => $deductionsData,
            'enable_pf' => $request->has('enable_pf'),
            'pf_rate_percentage' => $request->pf_rate_percentage ?? 12.00,
            'enable_esi' => $request->has('enable_esi'),
            'esi_rate_percentage' => $request->esi_rate_percentage ?? 0.75,
            'enable_pt' => $request->has('enable_pt'),
            'pt_state' => $request->pt_state ?? 'Maharashtra',
            'pt_amount' => $request->pt_amount ?? 0.00,
            'enable_tds' => $request->has('enable_tds'),
            'tds_deduction_amount' => $request->tds_deduction_amount ?? 0.00,
        ]);

        return redirect()->route('school.salary-templates.index')->with('success', 'Salary template updated successfully.');
    }

    /**
     * Remove the specified salary template from storage.
     */
    public function destroy(SalaryTemplate $salaryTemplate)
    {
        $salaryTemplate->delete();
        return redirect()->route('school.salary-templates.index')->with('success', 'Salary template deleted successfully.');
    }

    /**
     * API Endpoint to retrieve template parameters in JSON.
     */
    public function getJson(SalaryTemplate $template)
    {
        return response()->json($template);
    }
}

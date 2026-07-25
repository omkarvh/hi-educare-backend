<?php

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\Staff;
use App\Models\StaffSalary;
use App\Models\SalaryTemplate;
use Illuminate\Http\Request;

class StaffSalaryController extends Controller
{
    /**
     * Display the salary setting page.
     * Fetches a staff member and their salary, and prepares it for the view.
     */
    public function index(Request $request)
    {
        $staffMembers = Staff::with('user')->get();
        $selectedStaff = null;
        $salary = null;
        $templates = SalaryTemplate::orderBy('name')->get();

        if ($request->filled('staff_id')) {
            $selectedStaff = Staff::findOrFail($request->staff_id);
            $salary = StaffSalary::where('staff_id', $selectedStaff->id)->first();

            // Refinement: To improve the UI, we convert '0' values back to null
            // so the form displays them as empty fields, which is more intuitive.
            if ($salary) {
                if ($salary->earnings) {
                    $salary->earnings = collect($salary->earnings)->map(function ($amount) {
                        return $amount == 0 ? null : $amount;
                    })->all();
                }

                if ($salary->deductions) {
                    $salary->deductions = collect($salary->deductions)->map(function ($amount) {
                        return $amount == 0 ? null : $amount;
                    })->all();
                }
            }
        }

        return view('school.human-resource.salary.index', compact('staffMembers', 'selectedStaff', 'salary', 'templates'));
    }

    /**
     * Store or update the salary structure for a staff member.
     */
    public function store(Request $request)
    {
        $request->validate([
            'staff_id' => 'required|exists:staff,id',
            'salary_template_id' => 'nullable|exists:salary_templates,id',
            'basic_salary' => 'required|numeric|min:0',
            'earnings.*.name' => 'nullable|string',
            'earnings.*.amount' => 'nullable|numeric|min:0',
            'deductions.*.name' => 'nullable|string',
            'deductions.*.amount' => 'nullable|numeric|min:0',
            'pf_rate_percentage' => 'nullable|numeric|min:0|max:100',
            'esi_rate_percentage' => 'nullable|numeric|min:0|max:100',
            'pt_state' => 'nullable|string',
            'pt_amount' => 'nullable|numeric|min:0',
            'tds_deduction_amount' => 'nullable|numeric|min:0',
        ]);

        // Data Sanitization: Convert incoming dynamic rows into a clean JSON format.
        // This ensures that any empty amount is saved as '0' in the database.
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

        // Use updateOrCreate to either create a new salary record or update an existing one.
        StaffSalary::updateOrCreate(
            ['staff_id' => $request->staff_id],
            [
                'salary_template_id' => $request->salary_template_id,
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
            ]
        );

        return redirect()->back()->with('success', 'Salary structure saved successfully.');
    }
}
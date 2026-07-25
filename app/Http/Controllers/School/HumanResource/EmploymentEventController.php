<?php

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\SalaryTemplate;
use App\Models\Staff;
use App\Models\StaffEmploymentEvent;
use App\Models\StaffSalary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EmploymentEventController extends Controller
{
    /**
     * Record a promotion / role-change event: snapshot the current (from) values,
     * persist the event, then update the live staff record and salary in one transaction.
     */
    public function store(Request $request, Staff $staff)
    {
        if (!$request->user()->can('hr.promotion.manage')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'event_type'         => ['required', Rule::in(array_keys(StaffEmploymentEvent::TYPES))],
            'effective_date'     => 'required|date',
            'to_designation'     => 'nullable|string|max:255',
            'to_department'      => 'nullable|string|max:255',
            'to_salary'          => 'nullable|numeric|min:0',
            'salary_template_id' => ['nullable', Rule::exists('salary_templates', 'id')->where(fn ($q) => $q->where('school_id', Auth::user()->school_id))],
            'reason'             => 'nullable|string',
            'order_reference'    => 'nullable|string|max:255',
            'document'           => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:5120',
        ]);

        $currentSalary = StaffSalary::where('staff_id', $staff->id)->first();
        $fromSalary = $currentSalary?->basic_salary;

        try {
            DB::transaction(function () use ($request, $staff, $validated, $fromSalary) {
                $documentPath = null;
                if ($request->hasFile('document')) {
                    $documentPath = $request->file('document')->store('staff_employment_events/' . $staff->id, \App\Support\Media::diskFor('staff_employment_events'));
                }

                // Resolve the salary actually being applied (explicit amount wins over template basic).
                $template = !empty($validated['salary_template_id'])
                    ? SalaryTemplate::find($validated['salary_template_id'])
                    : null;
                $newBasic = $validated['to_salary'] ?? ($template?->basic_salary);

                StaffEmploymentEvent::create([
                    'staff_id'           => $staff->id,
                    'event_type'         => $validated['event_type'],
                    'effective_date'     => $validated['effective_date'],
                    'from_designation'   => $staff->designation,
                    'to_designation'     => $validated['to_designation'] ?: null,
                    'from_department'    => $staff->department,
                    'to_department'      => $validated['to_department'] ?: null,
                    'from_salary'        => $fromSalary,
                    'to_salary'          => $newBasic,
                    'salary_template_id' => $validated['salary_template_id'] ?? null,
                    'reason'             => $validated['reason'] ?? null,
                    'order_reference'    => $validated['order_reference'] ?? null,
                    'document_path'      => $documentPath,
                    'approved_by'        => Auth::id(),
                    'created_by'         => Auth::id(),
                ]);

                // Update the live "current" snapshot on the staff row (audited automatically).
                $staffUpdate = [];
                if (!empty($validated['to_designation'])) {
                    $staffUpdate['designation'] = $validated['to_designation'];
                }
                if (!empty($validated['to_department'])) {
                    $staffUpdate['department'] = $validated['to_department'];
                }
                if ($validated['event_type'] === 'confirmation') {
                    $staffUpdate['confirmation_date'] = $validated['effective_date'];
                }
                if (!empty($staffUpdate)) {
                    $staff->update($staffUpdate);
                }

                // Apply salary changes if a new salary or template was supplied.
                if ($template || $validated['to_salary'] !== null) {
                    $payload = ['staff_id' => $staff->id];

                    if ($template) {
                        $payload += [
                            'salary_template_id'   => $template->id,
                            'basic_salary'         => $template->basic_salary,
                            'earnings'             => $template->earnings,
                            'deductions'           => $template->deductions,
                            'enable_pf'            => $template->enable_pf,
                            'pf_rate_percentage'   => $template->pf_rate_percentage,
                            'enable_esi'           => $template->enable_esi,
                            'esi_rate_percentage'  => $template->esi_rate_percentage,
                            'enable_pt'            => $template->enable_pt,
                            'pt_state'             => $template->pt_state,
                            'pt_amount'            => $template->pt_amount,
                            'enable_tds'           => $template->enable_tds,
                            'tds_deduction_amount' => $template->tds_deduction_amount,
                        ];
                    }

                    // An explicit amount always overrides the template's basic.
                    if ($validated['to_salary'] !== null) {
                        $payload['basic_salary'] = $validated['to_salary'];
                    }

                    StaffSalary::updateOrCreate(['staff_id' => $staff->id], $payload);
                }
            });
        } catch (\Exception $e) {
            Log::error('Employment event failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to record the employment change. Please try again.');
        }

        return redirect()->route('school.staff.show', $staff)
            ->with('success', 'Employment change recorded and the staff record updated.');
    }

    /**
     * Remove an employment-event row (history correction). This does NOT revert the
     * live staff/salary record — it only deletes the audit entry.
     */
    public function destroy(Request $request, Staff $staff, StaffEmploymentEvent $employmentEvent)
    {
        if (!$request->user()->can('hr.promotion.manage')) {
            abort(403, 'Unauthorized action.');
        }

        if ($employmentEvent->staff_id !== $staff->id) {
            abort(403, 'Event does not belong to this staff member.');
        }

        if ($employmentEvent->document_path) {
            \App\Support\Media::delete($employmentEvent->document_path);
        }
        $employmentEvent->delete();

        return back()->with('success', 'Employment history entry removed. The current staff record was left unchanged.');
    }
}

<?php

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\AppraisalCycle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AppraisalCycleController extends Controller
{
    public function index()
    {
        $cycles = AppraisalCycle::withCount('appraisals')->latest()->get();
        return view('school.human-resource.appraisal.cycles.index', compact('cycles'));
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $data['created_by'] = Auth::id();
        AppraisalCycle::create($data);
        return back()->with('success', 'Appraisal cycle created.');
    }

    public function update(Request $request, AppraisalCycle $appraisal_cycle)
    {
        $appraisal_cycle->update($this->validateData($request));
        return back()->with('success', 'Appraisal cycle updated.');
    }

    public function destroy(AppraisalCycle $appraisal_cycle)
    {
        // Cascades to appraisals + scores via FK; block if any appraisal is acknowledged (locked record).
        if ($appraisal_cycle->appraisals()->where('status', 'acknowledged')->exists()) {
            return back()->with('error', 'Cannot delete — this cycle has acknowledged appraisals.');
        }
        $appraisal_cycle->delete();
        return back()->with('success', 'Appraisal cycle deleted.');
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'name'       => 'required|string|max:255',
            'start_date' => 'nullable|date',
            'end_date'   => 'nullable|date|after_or_equal:start_date',
            'status'     => ['required', Rule::in(array_keys(AppraisalCycle::STATUSES))],
        ]);
    }
}

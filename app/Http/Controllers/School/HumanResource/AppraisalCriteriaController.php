<?php

namespace App\Http\Controllers\School\HumanResource;

use App\Http\Controllers\Controller;
use App\Models\AppraisalCriteria;
use Illuminate\Http\Request;

class AppraisalCriteriaController extends Controller
{
    public function index()
    {
        $criteria = AppraisalCriteria::orderBy('sort_order')->orderBy('name')->get();
        return view('school.human-resource.appraisal.criteria.index', compact('criteria'));
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        AppraisalCriteria::create($data);
        return back()->with('success', 'Criterion added.');
    }

    public function update(Request $request, AppraisalCriteria $appraisal_criterion)
    {
        $data = $this->validateData($request);
        $appraisal_criterion->update($data);
        return back()->with('success', 'Criterion updated.');
    }

    public function destroy(AppraisalCriteria $appraisal_criterion)
    {
        $appraisal_criterion->delete();
        return back()->with('success', 'Criterion deleted.');
    }

    private function validateData(Request $request): array
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'weight'      => 'required|numeric|min:0.1|max:100',
            'max_score'   => 'required|integer|min:1|max:100',
            'category'    => 'nullable|string|max:255',
            'sort_order'  => 'nullable|integer|min:0',
            'is_active'   => 'nullable|boolean',
        ]);
        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;
        return $validated;
    }
}

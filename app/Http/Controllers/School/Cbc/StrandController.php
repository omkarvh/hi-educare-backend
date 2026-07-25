<?php

namespace App\Http\Controllers\School\Cbc;

use App\Http\Controllers\Controller;
use App\Models\CbcStrand;
use App\Models\CbcSubStrand;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StrandController extends Controller
{
    public function index(Request $request)
    {
        $school = Auth::user()->school;

        // Get subjects with their class assignments, grouped by class for clean display
        $subjects = Subject::with('schoolClasses')
            ->orderBy('name')
            ->get();

        // Group: unique subject names (for CBC strands, we don't need per-class duplication)
        $uniqueSubjects = $subjects->unique('name')->sortBy('name')->values();

        // Also build a class-grouped structure for optgroup display
        $classesList = SchoolClass::orderedByLevel()->with(['subjects' => fn($q) => $q->orderBy('name')])->get();

        $strands = collect();

        if ($request->filled('subject_id')) {
            $strands = CbcStrand::where('subject_id', $request->subject_id)
                ->with('subStrands')
                ->orderBy('name')
                ->get();
        }

        return view('school.cbc.strands.index', compact('subjects', 'uniqueSubjects', 'classesList', 'strands'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'name' => 'required|string|max:255',
            'sub_strands' => 'nullable|array',
            'sub_strands.*.name' => 'required|string|max:255',
            'sub_strands.*.learning_outcome' => 'nullable|string',
            'sub_strands.*.rubric_1' => 'nullable|string|max:255',
            'sub_strands.*.rubric_2' => 'nullable|string|max:255',
            'sub_strands.*.rubric_3' => 'nullable|string|max:255',
            'sub_strands.*.rubric_4' => 'nullable|string|max:255',
        ]);

        $strand = CbcStrand::create([
            'subject_id' => $validated['subject_id'],
            'name' => $validated['name'],
        ]);

        if (!empty($validated['sub_strands'])) {
            foreach ($validated['sub_strands'] as $subStrandData) {
                $strand->subStrands()->create($subStrandData);
            }
        }

        return redirect()->back()->with('success', 'Strand created successfully.');
    }

    public function show(CbcStrand $strand)
    {
        $strand->load('subStrands', 'subject');

        return view('school.cbc.strands.show', compact('strand'));
    }

    public function update(Request $request, CbcStrand $strand)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $strand->update($validated);

        return redirect()->back()->with('success', 'Strand updated successfully.');
    }

    public function destroy(CbcStrand $strand)
    {
        $strand->delete();

        return redirect()->back()->with('success', 'Strand deleted successfully.');
    }

    public function addSubStrand(Request $request, CbcStrand $strand)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'learning_outcome' => 'nullable|string',
            'rubric_1' => 'nullable|string|max:255',
            'rubric_2' => 'nullable|string|max:255',
            'rubric_3' => 'nullable|string|max:255',
            'rubric_4' => 'nullable|string|max:255',
        ]);

        $strand->subStrands()->create($validated);

        return redirect()->back()->with('success', 'Sub-strand added successfully.');
    }
}

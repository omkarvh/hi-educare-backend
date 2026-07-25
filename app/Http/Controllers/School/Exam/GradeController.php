<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Models\ExamMark;
use App\Models\Grade;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GradeController extends Controller
{
    public function index()
    {
        $grades = Grade::orderBy('max_percentage', 'desc')->get();
        return view('school.exams.grades.index', compact('grades'));
    }

    public function create()
    {
        return view('school.exams.grades.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'min_percentage' => 'required|numeric|min:0|max:100',
            'max_percentage' => 'required|numeric|min:0|max:100|gte:min_percentage',
            'description' => 'nullable|string|max:255',
        ]);

        // Check for overlapping grade ranges within the same school
        $overlap = $this->findOverlappingGrade(
            (float) $request->min_percentage,
            (float) $request->max_percentage,
            excludeId: null
        );

        if ($overlap) {
            return back()->withErrors([
                'min_percentage' => "This range overlaps with grade \"{$overlap->name}\" ({$overlap->min_percentage}%–{$overlap->max_percentage}%).",
            ])->withInput();
        }

        Grade::create($validated);

        return redirect()->route('school.grades.index')->with('success', 'Grade created successfully.');
    }

    public function edit(Grade $grade)
    {
        return view('school.exams.grades.edit', compact('grade'));
    }

    public function update(Request $request, Grade $grade)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'min_percentage' => 'required|numeric|min:0|max:100',
            'max_percentage' => 'required|numeric|min:0|max:100|gte:min_percentage',
            'description' => 'nullable|string|max:255',
        ]);

        // Check for overlapping grade ranges, excluding the current grade
        $overlap = $this->findOverlappingGrade(
            (float) $request->min_percentage,
            (float) $request->max_percentage,
            excludeId: $grade->id
        );

        if ($overlap) {
            return back()->withErrors([
                'min_percentage' => "This range overlaps with grade \"{$overlap->name}\" ({$overlap->min_percentage}%–{$overlap->max_percentage}%).",
            ])->withInput();
        }

        $grade->update($validated);

        return redirect()->route('school.grades.index')->with('success', 'Grade updated successfully.');
    }

    public function destroy(Grade $grade)
    {
        $schoolId = Auth::user()->school_id;

        // Only block deletion if exam marks exist for THIS school
        $hasMarks = ExamMark::where('school_id', $schoolId)->exists();
        if ($hasMarks) {
            return redirect()->route('school.grades.index')
                ->with('error', 'Cannot delete grades while exam marks exist. Remove all marks first or deactivate the grade instead.');
        }

        $grade->delete();
        return redirect()->route('school.grades.index')->with('success', 'Grade deleted successfully.');
    }

    /**
     * Check if a grade range overlaps with any existing grade in the same school.
     */
    private function findOverlappingGrade(float $min, float $max, ?int $excludeId): ?Grade
    {
        $schoolId = Auth::user()->school_id;

        $query = Grade::where('school_id', $schoolId)
            ->where(function ($q) use ($min, $max) {
                // New range starts within existing range
                $q->where(function ($q2) use ($min, $max) {
                    $q2->where('min_percentage', '<=', $max)
                        ->where('max_percentage', '>=', $min);
                });
            });

        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->first();
    }
}

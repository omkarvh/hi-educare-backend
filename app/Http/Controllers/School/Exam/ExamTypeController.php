<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Models\ExamType;
use Illuminate\Http\Request;

class ExamTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $examTypes = ExamType::all();
        return view('school.exams.types.index', compact('examTypes'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('school.exams.types.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'abbreviation' => 'nullable|string|max:255',
        ]);

        ExamType::create($validated);

        return redirect()->route('school.exam-types.index')->with('success', 'Exam Type created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ExamType $examType)
    {
        return view('school.exams.types.edit', compact('examType'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ExamType $examType)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'abbreviation' => 'nullable|string|max:255',
        ]);

        $examType->update($validated);

        return redirect()->route('school.exam-types.index')->with('success', 'Exam Type updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ExamType $examType)
    {
        if (\App\Models\ExamMarkDistribution::where('exam_type_id', $examType->id)->exists()) {
            return redirect()->route('school.exam-types.index')
                ->with('error', 'Cannot delete this exam type because it is used in mark distributions. Remove those distributions first.');
        }

        $examType->delete();
        return redirect()->route('school.exam-types.index')->with('success', 'Exam Type deleted successfully.');
    }
}

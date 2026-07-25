<?php

namespace App\Http\Controllers\School\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StudentCategoryController extends Controller
{
    public function index()
    {
        // H-3 FIX: Scope to current school only
        $categories = StudentCategory::where('school_id', Auth::user()->school_id)
            ->latest()
            ->get();
        return view('school.student.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('school.student.categories.create');
    }

    public function store(Request $request)
    {
        $schoolId = Auth::user()->school_id;

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('student_categories', 'name')->where('school_id', $schoolId),
            ],
        ]);

        StudentCategory::create([
            'school_id' => $schoolId,
            'name'      => $request->name,
        ]);

        return redirect()->route('school.student-categories.index')->with('success', 'Category created.');
    }

    public function edit(StudentCategory $studentCategory)
    {
        // H-3 FIX: Ownership check
        if ($studentCategory->school_id !== Auth::user()->school_id) {
            abort(403);
        }
        return view('school.student.categories.edit', compact('studentCategory'));
    }

    public function update(Request $request, StudentCategory $studentCategory)
    {
        // H-3 FIX: Ownership check
        if ($studentCategory->school_id !== Auth::user()->school_id) {
            abort(403);
        }

        $schoolId = Auth::user()->school_id;

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('student_categories', 'name')
                    ->where('school_id', $schoolId)
                    ->ignore($studentCategory->id),
            ],
        ]);

        $studentCategory->update($request->only('name'));

        return redirect()->route('school.student-categories.index')->with('success', 'Category updated.');
    }

    public function destroy(StudentCategory $studentCategory)
    {
        // H-3 FIX: Ownership check
        if ($studentCategory->school_id !== Auth::user()->school_id) {
            abort(403);
        }

        if (\App\Models\Student::where('student_category_id', $studentCategory->id)->exists()) {
            return redirect()->route('school.student-categories.index')
                ->with('error', 'Cannot delete this category because students are assigned to it.');
        }

        $studentCategory->delete();
        return redirect()->route('school.student-categories.index')->with('success', 'Category deleted.');
    }
}

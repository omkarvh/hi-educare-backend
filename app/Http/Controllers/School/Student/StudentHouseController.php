<?php

namespace App\Http\Controllers\School\Student;

use App\Http\Controllers\Controller;
use App\Models\StudentHouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class StudentHouseController extends Controller
{
    public function index()
    {
        $houses = StudentHouse::where('school_id', Auth::user()->school_id)
            ->withCount('students')
            ->latest()
            ->get();
        return view('school.student.houses.index', compact('houses'));
    }

    public function create()
    {
        return view('school.student.houses.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('student_houses')->where('school_id', Auth::user()->school_id)]
        ]);

        StudentHouse::create([
            'school_id' => Auth::user()->school_id, 
            'name' => $request->name
        ]);

        return redirect()->route('school.student-houses.index')->with('success', 'Student House created successfully.');
    }

    public function edit(StudentHouse $studentHouse)
    {
        if ($studentHouse->school_id !== Auth::user()->school_id) { abort(404); }
        return view('school.student.houses.edit', compact('studentHouse'));
    }

    public function update(Request $request, StudentHouse $studentHouse)
    {
        if ($studentHouse->school_id !== Auth::user()->school_id) { abort(404); }
        
        $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('student_houses')->where('school_id', Auth::user()->school_id)->ignore($studentHouse->id)]
        ]);

        $studentHouse->update($request->only('name'));

        return redirect()->route('school.student-houses.index')->with('success', 'Student House updated successfully.');
    }

    public function destroy(StudentHouse $studentHouse)
    {
        if ($studentHouse->school_id !== Auth::user()->school_id) { abort(404); }
        
        if ($studentHouse->students()->exists()) {
            return redirect()->back()->with('error', 'Cannot delete House because it has students assigned.');
        }

        $studentHouse->delete();
        return redirect()->route('school.student-houses.index')->with('success', 'Student House deleted successfully.');
    }
}

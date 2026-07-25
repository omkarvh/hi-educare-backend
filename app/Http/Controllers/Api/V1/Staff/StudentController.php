<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use App\Http\Resources\StudentResource;
use App\Http\Resources\StudentProfileResource;

class StudentController extends Controller
{
    /**
     * Search for students.
     */
    public function index(Request $request)
    {
        // Add permission check if needed: if (! $request->user()->can('student.view')) abort(403);
        
        $query = Student::query()->where('school_id', $request->user()->school_id);

        if ($request->has('search')) {
            $searchTerm = $request->input('search');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('admission_no', 'like', "%{$searchTerm}%")
                  ->orWhere('roll_no', 'like', "%{$searchTerm}%")
                  ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$searchTerm}%"]);
            });
        }

        $students = $query->with('currentSession.schoolClass', 'currentSession.section')
                          ->latest()->paginate(20);

        return StudentResource::collection($students);
    }

    /**
     * Display a detailed profile of a single student.
     */
    public function show(Request $request, Student $student)
    {
        // Security check to ensure student belongs to the staff's school
        if ($student->school_id !== $request->user()->school_id) {
            abort(404);
        }

        // Load all necessary data efficiently
        $student->load([
            'currentSession.schoolClass',
            'currentSession.section',
            'category',
            'school',
        ])->loadSum('studentFees as total_assigned_fees', 'total_amount')
          ->loadSum('studentFees as total_paid_fees', 'paid_amount')
          ->loadSum('studentFees as total_due_fees', 'due_amount');


        return new StudentProfileResource($student);
    }
}
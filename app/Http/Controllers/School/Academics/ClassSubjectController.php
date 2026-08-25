<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClassSubjectController extends Controller
{
    public function index()
    {
        // Get all classes, eager loading the subjects that are already assigned to them
        $classes = SchoolClass::with('subjects')->orderedByLevel()->get();
        $subjects = Subject::all();

        return view('school.academics.assign-subjects.index', compact('classes', 'subjects'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'assignments' => 'present|array',
        ]);

        DB::transaction(function () use ($request) {
            // Pre-load all classes in a single query (avoid N queries inside loop)
            $allClasses = SchoolClass::all()->keyBy('id');

            foreach ($allClasses as $classId => $class) {
                if (isset($request->assignments[$classId]) && !empty($request->assignments[$classId])) {
                    $class->subjects()->sync($request->assignments[$classId]);
                } else {
                    $class->subjects()->sync([]);
                }
            }
        });

        return redirect()->back()->with('success', 'Subjects assigned to classes successfully.');
    }
}
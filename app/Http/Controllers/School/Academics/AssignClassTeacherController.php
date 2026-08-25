<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssignClassTeacherController extends Controller
{
    public function index()
    {
        // Get all classes, eager loading their sections and the required relationships
        $classes = SchoolClass::with([
            'sections', 
            'subjects.assignedTeachers' => function ($query) {
                // We need to know which teachers are assigned to which subject in each section
                // This is a complex relationship, so we load it efficiently.
            }
        ])->orderedByLevel()->get();

        // Get all subjects and teachers for the dropdowns
        $subjects = Subject::all();
        $teachers = Staff::whereHas('user', fn($q) => $q->where('user_type', 'teacher'))->with('user')->get();

        // Get the current assignments to display them
        $assignments = DB::table('section_subject_staff')->get()->groupBy('section_id');

        return view('school.academics.assign-teacher.index', compact('classes', 'subjects', 'teachers', 'assignments'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'assignments' => 'present|array',
        ]);

        // Use a transaction for data integrity
        DB::transaction(function () use ($request) {
            // First, clear all existing assignments for the sections being updated
            $sectionIds = array_keys($request->assignments);
            DB::table('section_subject_staff')->whereIn('section_id', $sectionIds)->delete();

            // Collect all rows first, then batch insert
            $rows = [];
            $now = now();
            foreach ($request->assignments as $sectionId => $subjects) {
                foreach ($subjects as $subjectId => $teachers) {
                    foreach ($teachers as $teacherId) {
                        if ($teacherId) {
                            $rows[] = [
                                'section_id' => $sectionId,
                                'subject_id' => $subjectId,
                                'staff_id' => $teacherId,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }
                }
            }

            // Single bulk insert instead of N individual queries
            if (!empty($rows)) {
                foreach (array_chunk($rows, 500) as $chunk) {
                    DB::table('section_subject_staff')->insert($chunk);
                }
            }
        });

        return redirect()->back()->with('success', 'Teacher assignments updated successfully.');
    }
}
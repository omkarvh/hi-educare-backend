<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\AcademicSession;
use Illuminate\Support\Facades\DB;

class AssignElectiveController extends Controller
{
    /**
     * Show the assignment interface.
     */
    public function index(Request $request)
    {
        $classes = SchoolClass::orderedByLevel()->get();
        $students = collect();
        $electiveSubjects = collect();
        $selectedClassId = $request->class_id;
        $selectedSectionId = $request->section_id;

        if ($request->filled(['class_id', 'section_id'])) {
            $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();

            // 1. Get Elective Subjects assigned to this CLASS
            // (A subject must be available in the Class to be assigned to a student)
            $electiveSubjects = Subject::elective()
                ->whereHas('schoolClasses', function($q) use ($selectedClassId) {
                    $q->where('school_class_id', $selectedClassId);
                })
                ->get()
                ->groupBy('elective_group_name');

            // 2. Get Students in this Section
            $students = \App\Models\Student::with(['electiveSubjects' => function($q) use ($currentSessionId) {
                    $q->wherePivot('academic_session_id', $currentSessionId);
                }])
                ->whereHas('sessions', function($q) use ($selectedSectionId, $currentSessionId) {
                    $q->where('section_id', $selectedSectionId)
                      ->where('academic_session_id', $currentSessionId);
                })
                ->where('status', 'active')
                ->orderBy('first_name')
                ->get();
        }

        return view('school.academics.assign_electives.index', compact('classes', 'students', 'electiveSubjects', 'selectedClassId', 'selectedSectionId'));
    }

    /**
     * Store the assignments.
     */
    public function store(Request $request)
    {
        $request->validate([
            'class_id' => 'required',
            'section_id' => 'required',
        ]);

        $currentSessionId = app(\App\Services\Academic\AcademicYearService::class)->currentId();
        
        // $request->assignments is an array: [student_id => [subject_id_1, subject_id_2]]

        try {
            DB::transaction(function() use ($request, $currentSessionId) {
                
                if ($request->has('assignments')) {
                    $studentIds = array_keys($request->assignments);

                    // 1. Bulk delete all existing electives for these students in this session
                    DB::table('student_elective_subjects')
                        ->whereIn('student_id', $studentIds)
                        ->where('academic_session_id', $currentSessionId)
                        ->delete();

                    // 2. Collect all new rows and batch insert
                    $rows = [];
                    $now = now();
                    foreach ($request->assignments as $studentId => $subjectIds) {
                        if (is_array($subjectIds)) {
                            foreach ($subjectIds as $subjectId) {
                                if (!empty($subjectId)) {
                                    $rows[] = [
                                        'student_id' => $studentId,
                                        'subject_id' => $subjectId,
                                        'academic_session_id' => $currentSessionId,
                                        'assigned_date' => $now,
                                        'created_at' => $now,
                                        'updated_at' => $now,
                                    ];
                                }
                            }
                        }
                    }

                    if (!empty($rows)) {
                        foreach (array_chunk($rows, 500) as $chunk) {
                            DB::table('student_elective_subjects')->insert($chunk);
                        }
                    }
                }
            });

            return redirect()->back()->with('success', 'Elective subjects assigned successfully.');

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to assign subjects: ' . $e->getMessage());
        }
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\ExamMark;
use App\Models\ExamMarkDistribution;
use App\Models\AcademicSession;
use App\Models\TeacherClass; // Assuming you have a model linking teachers to classes/sections

class ExamMarksController extends Controller
{
    /**
     * Get the initial list of exams. Classes will be fetched separately.
     */
    public function getOptions(Request $request)
    {
        $exams = Exam::latest()->get(['id', 'name']);
        
        return response()->json([
            'exams' => $exams,
        ]);
    }

    /**
     * ✅ CORRECTED METHOD
     * Get the classes that have a marks distribution setup for a specific exam.
     * This respects the user's role (Admin vs. Teacher).
     */
    public function getClassesForExam(Request $request, $exam_id)
    {
        $user = $request->user();

        // 1. Find all class IDs that have a marks setup for the given exam.
        $configuredClassIds = ExamMarkDistribution::where('exam_id', $exam_id)
            ->distinct()
            ->pluck('school_class_id');

        // The '->orderBy('order')' has been removed from the next line.
        $classQuery = SchoolClass::whereIn('id', $configuredClassIds);

        // 2. If the user is a teacher, further filter the classes to only those they are assigned to.
        if ($user->user_type === 'teacher') {
            // N6: Use the staff relationship (correct for this codebase) with null guard
            $staff = $user->staff;
            if (!$staff) {
                return response()->json([]); // Teacher without staff profile
            }

            $teacherClassIds = \DB::table('section_subject_staff')
                                    ->where('staff_id', $staff->id)
                                    ->pluck('section_id');

            // Get the class IDs from the sections this teacher is assigned to
            $teacherClassIds = \App\Models\Section::whereIn('id', $teacherClassIds)
                                    ->pluck('school_class_id');
                                            
            // The teacher will only see classes that BOTH have an exam setup AND are assigned to them.
            $classQuery->whereIn('id', $teacherClassIds);
        }

        $classes = $classQuery->get(['id', 'name']);

        return response()->json($classes);
    }


    /**
     * Get sections for a given class ID.
     */
    public function getSectionsForClass(Request $request, $class_id)
    {
        $sections = Section::where('school_class_id', $class_id)->get(['id', 'name']);
        return response()->json($sections);
    }



    /**
     * ✅ FINAL, SECURE, AND SCHEMA-CONFIRMED VERSION
     */
    public function getStudentsAndStructure(Request $request)
    {
        $request->validate([
            'exam_id' => 'required|exists:exams,id',
            'class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
        ]);

        $user = $request->user();
        $examId = $request->exam_id;
        $classId = $request->class_id;
        $sectionId = $request->section_id;

        // 1. Get the base exam's mark distribution structure
        $distributions = ExamMarkDistribution::with('subject:id,name', 'examType:id,name')
            ->where('exam_id', $examId)
            ->where('school_class_id', $classId)
            ->get();
            
        // 2. Filter subjects if the user is a teacher
        if ($user->user_type === 'teacher' && $user->staff) {
            $staffId = $user->staff->id; 
            $teacherSubjectIds = \DB::table('section_subject_staff')
                                    ->where('section_id', $sectionId)
                                    ->where('staff_id', $staffId)
                                    ->pluck('subject_id');
            $distributions = $distributions->whereIn('subject_id', $teacherSubjectIds);
        }

        // 3. Get the students
        $students = collect();
        $currentSession = AcademicSession::where('is_current', true)->first();
        if ($currentSession) {
            $students = Student::whereHas('sessions', function ($query) use ($classId, $sectionId, $currentSession) {
                $query->where('school_class_id', $classId)
                      ->where('section_id', $sectionId)
                      ->where('academic_session_id', $currentSession->id);
            })->get(['id', 'first_name', 'last_name', 'admission_no', 'roll_no']);

            $studentIds = $students->pluck('id');
            $distributionIds = $distributions->pluck('id');

            $existingMarks = ExamMark::whereIn('student_id', $studentIds)
                ->whereIn('exam_mark_distribution_id', $distributionIds)
                ->get()
                ->keyBy(fn($item) => $item->student_id . '-' . $item->exam_mark_distribution_id);
        }

        if ($students->isEmpty() || $distributions->isEmpty()) {
            return response()->json(['message' => 'No students or assigned subjects found for this selection.'], 404);
        }

        // 4. Combine data for the app
        $studentData = $students->map(function ($student) use ($distributions, $existingMarks) {
            $marks = $distributions->map(function ($dist) use ($student, $existingMarks) {
                $markKey = $student->id . '-' . $dist->id;
                $existingMark = $existingMarks->get($markKey);
                return [
                    'distribution_id' => $dist->id,
                    'marks_obtained' => optional($existingMark)->marks_obtained,
                    'attendance_status' => optional($existingMark)->attendance_status ?? 'present',
                ];
            });
            return [
                'id' => $student->id,
                'full_name' => $student->full_name,
                'roll_no' => $student->roll_no,
                // ✅ THE FIX IS HERE: Add .values() to ensure this is always a JSON array
                'marks' => $marks->values(), 
            ];
        });

        return response()->json([
            'distributions' => $distributions->values(),
            'students' => $studentData,
        ]);
    }
    
    /**
     * Store the marks submitted from the app.
     */
    public function storeMarks(Request $request)
    {
        $request->validate([
            'marks' => 'required|array',
        ]);

        foreach ($request->marks as $markData) {
            $distribution = ExamMarkDistribution::find($markData['distribution_id']);
            if (!$distribution) continue;
            
            $validated = validator($markData, [
                'student_id' => 'required|exists:students,id',
                'distribution_id' => 'required|exists:exam_mark_distributions,id',
                'marks_obtained' => ['nullable', 'numeric', 'min:0', 'max:' . $distribution->max_marks],
                'attendance_status' => 'required|in:present,absent',
            ])->validate();

            ExamMark::updateOrCreate(
                [
                    'student_id' => $validated['student_id'],
                    'exam_mark_distribution_id' => $validated['distribution_id'],
                ],
                [
                    'marks_obtained' => $validated['attendance_status'] === 'absent' ? null : $validated['marks_obtained'],
                    'attendance_status' => $validated['attendance_status'],
                    'school_id' => auth()->user()->school_id,
                ]
            );
        }

        return response()->json(['message' => 'Marks saved successfully!']);
    }
}
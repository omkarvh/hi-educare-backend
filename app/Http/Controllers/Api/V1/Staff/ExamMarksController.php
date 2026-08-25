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

        // orderedByLevel() so the app's class picker matches the school's own
        // order; unordered, this returned rows in whatever order the storage
        // engine produced. See docs/class-ordering-consistency-plan.md.
        $classQuery = SchoolClass::whereIn('id', $configuredClassIds)->orderedByLevel();

        // 2. If the user is a teacher, further filter the classes to only those they are assigned to.
        if ($user->user_type === 'teacher') {
            // N6: Use the staff relationship (correct for this codebase) with null guard
            $staff = $user->staff;
            if (!$staff) {
                return response()->json([]); // Teacher without staff profile
            }

            // Sections they teach a subject in, PLUS sections they supervise as
            // class coordinator or section in-charge. Reading only
            // section_subject_staff here left a section in-charge with no
            // subject of their own staring at an empty class dropdown.
            $teacherSectionIds = $staff->getGradableSectionIds();

            // Get the class IDs from the sections this teacher is assigned to
            $teacherClassIds = \App\Models\Section::whereIn('id', $teacherSectionIds)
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
        $query = Section::where('school_class_id', $class_id);

        // Without this a teacher saw every section of the class, picked a
        // sibling section and got a bare rejection from the next call.
        $user = $request->user();
        if ($user->user_type === 'teacher' && $user->staff) {
            $query->whereIn('id', $user->staff->getGradableSectionIds());
        }

        $sections = $query->get(['id', 'name']);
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
            
        // 2. Filter subjects if the user is a teacher. A null return means the
        // teacher supervises this section (class coordinator / section
        // in-charge), so every subject of it is theirs to enter.
        if ($user->user_type === 'teacher' && $user->staff) {
            $teacherSubjectIds = $user->staff->getGradableSubjectIdsForSection((int) $sectionId);

            if ($teacherSubjectIds !== null) {
                $distributions = $distributions->whereIn('subject_id', $teacherSubjectIds);
            }
        }

        // 3. Get the students
        $students = collect();
        $currentSession = AcademicSession::where('is_current', true)->first();
        if ($currentSession) {
            // Mirrors the web Enter Marks screen: the register minus recorded exits.
            $enr = Student::ENROLLMENT_ALIAS;

            $students = Student::onRegister($currentSession->id)
                ->withoutExited()
                ->where("{$enr}.school_class_id", $classId)
                ->where("{$enr}.section_id", $sectionId)
                ->get(['students.id', 'students.first_name', 'students.last_name', 'students.admission_no', 'students.roll_no']);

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

        $user = $request->user();
        $staff = $user->user_type === 'teacher' ? $user->staff : null;

        foreach ($request->marks as $markData) {
            $distribution = ExamMarkDistribution::find($markData['distribution_id']);
            if (!$distribution) continue;

            // The read side is scoped, so the write side must be too — otherwise
            // any staff account can post marks for any class by guessing a
            // distribution id.
            if ($distribution->isLocked()) {
                return response()->json([
                    'message' => 'These marks have been finalised and locked. Ask an administrator to unlock them before editing.',
                ], 423);
            }

            if ($staff && !$this->staffMayGrade($staff, $distribution)) {
                return response()->json([
                    'message' => 'You are not assigned to enter marks for this class/subject.',
                ], 403);
            }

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

    /**
     * Whether a teacher may enter marks for a distribution: they must either
     * supervise a section of that class (class coordinator / section in-charge)
     * or teach that subject in one of its sections.
     */
    private function staffMayGrade(\App\Models\Staff $staff, ExamMarkDistribution $dist): bool
    {
        $sectionIds = Section::where('school_class_id', $dist->school_class_id)->pluck('id');

        if ($staff->getSupervisedSectionIds()->intersect($sectionIds)->isNotEmpty()) {
            return true;
        }

        return \DB::table('section_subject_staff')
            ->where('staff_id', $staff->id)
            ->where('subject_id', $dist->subject_id)
            ->whereIn('section_id', $sectionIds)
            ->exists();
    }
}
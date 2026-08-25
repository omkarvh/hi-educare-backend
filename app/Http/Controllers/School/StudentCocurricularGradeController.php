<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\AcademicSession;
use App\Models\CocurricularArea;
use App\Models\StudentCocurricularGrade;

class StudentCocurricularGradeController extends Controller
{
    public function index(Request $request)
    {
        $classes = SchoolClass::orderedByLevel()->get();
        $sections = collect();
        $students = collect();
        $existingGrades = collect();

        $selectedClassId = $request->input('class_id');
        $selectedSectionId = $request->input('section_id');
        $selectedExamId = $request->input('exam_id');

        $cocurricularAreas = $selectedClassId
            ? CocurricularArea::forClass((int) $selectedClassId)->get()
            : collect();

        if ($selectedClassId) {
            $sections = Section::where('school_class_id', $selectedClassId)->get();
        }

        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();
        $exams = $currentSession ? \App\Models\Exam::where('academic_session_id', $currentSession->id)->get() : collect();

        // Default to the full register so a promoted class's grades can still be
        // entered; 'active' narrows to currently-studying pupils only.
        $enrollmentScope = $request->input('enrollment_scope') === 'active' ? 'active' : 'register';

        if ($selectedClassId && $selectedSectionId && $currentSession) {
            $enr = Student::ENROLLMENT_ALIAS;

            $students = Student::onRegister($currentSession->id)
                ->withoutExited()
                ->when($enrollmentScope === 'active', fn ($q) => $q->currentlyStudyingOnly())
                ->where("{$enr}.school_class_id", $selectedClassId)
                ->where("{$enr}.section_id", $selectedSectionId)
                ->get();

            $studentIds = $students->pluck('id');
            $existingGradesQuery = StudentCocurricularGrade::whereIn('student_id', $studentIds)
                ->where('academic_session_id', $currentSession->id);

            if ($selectedExamId) {
                $existingGradesQuery->where('exam_id', $selectedExamId);
            } else {
                $existingGradesQuery->whereNull('exam_id');
            }

            $existingGrades = $existingGradesQuery->get()
                ->keyBy(function ($item) {
                    return $item->student_id . '-' . $item->cocurricular_area_id;
                });
        }

        return view('school.cocurricular.grades.entry', compact(
            'classes',
            'sections',
            'exams',
            'students',
            'cocurricularAreas',
            'existingGrades',
            'selectedClassId',
            'selectedSectionId',
            'selectedExamId',
            'enrollmentScope'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'exam_id' => 'nullable|exists:exams,id',
            'grades' => 'required|array',
        ]);

        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();
        if (!$currentSession) {
            return redirect()->back()->with('error', 'No active academic session found.');
        }

        foreach ($request->grades as $studentId => $areaGrades) {
            foreach ($areaGrades as $areaId => $gradeData) {
                // Only save if a grade is actually entered
                if (!empty($gradeData['grade'])) {
                    StudentCocurricularGrade::updateOrCreate(
                        [
                            'student_id' => $studentId,
                            'academic_session_id' => $currentSession->id,
                            'cocurricular_area_id' => $areaId,
                            'exam_id' => $request->exam_id,
                        ],
                        [
                            'grade' => $gradeData['grade'],
                            'remarks' => $gradeData['remarks'],
                        ]
                    );
                }
            }
        }

        return redirect()->back()->with('success', 'Cocurricular grades saved successfully.');
    }
}

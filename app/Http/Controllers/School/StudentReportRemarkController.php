<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\StudentReportRemark;

class StudentReportRemarkController extends Controller
{
    public function index(Request $request)
    {
        $classes = SchoolClass::orderedByLevel()->get();
        $sections = collect();
        $students = collect();
        $existingRemarks = collect();

        $selectedClassId = $request->input('class_id');
        $selectedSectionId = $request->input('section_id');
        $selectedExamId = $request->input('exam_id');

        if ($selectedClassId) {
            $sections = Section::where('school_class_id', $selectedClassId)->get();
        }

        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();
        $exams = $currentSession ? Exam::where('academic_session_id', $currentSession->id)->get() : collect();

        // Default to the full register so a promoted class's remarks can still be
        // written; 'active' narrows to currently-studying pupils only.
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
            $existingRemarksQuery = StudentReportRemark::whereIn('student_id', $studentIds)
                ->where('academic_session_id', $currentSession->id);

            if ($selectedExamId) {
                $existingRemarksQuery->where('exam_id', $selectedExamId);
            } else {
                $existingRemarksQuery->whereNull('exam_id');
            }

            // Key by student_id and remark_type (e.g., "1-class_teacher")
            $existingRemarks = $existingRemarksQuery->get()->keyBy(function ($item) {
                return $item->student_id . '-' . $item->remark_type;
            });
        }

        return view('school.remarks.entry', compact(
            'classes',
            'sections',
            'exams',
            'students',
            'existingRemarks',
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
            'remarks' => 'required|array',
        ]);

        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull();
        if (!$currentSession) {
            return redirect()->back()->with('error', 'No active academic session found.');
        }

        foreach ($request->remarks as $studentId => $remarkData) {
            foreach ($remarkData as $type => $text) {
                if (!empty(trim($text))) {
                    StudentReportRemark::updateOrCreate(
                        [
                            'student_id' => $studentId,
                            'academic_session_id' => $currentSession->id,
                            'exam_id' => $request->exam_id,
                            'remark_type' => $type,
                        ],
                        [
                            'remark' => trim($text),
                        ]
                    );
                } else {
                    // If empty, delete existing if any
                    StudentReportRemark::where([
                        'student_id' => $studentId,
                        'academic_session_id' => $currentSession->id,
                        'exam_id' => $request->exam_id,
                        'remark_type' => $type,
                    ])->delete();
                }
            }
        }

        return redirect()->back()->with('success', 'Report remarks saved successfully.');
    }
}

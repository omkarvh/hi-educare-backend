<?php

namespace App\Http\Controllers\School\Cbc;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\CbcAssessment;
use App\Models\CbcAssessmentRecord;
use App\Models\CbcPortfolio;
use App\Models\CbcStrand;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AssessmentController extends Controller
{
    public function index(Request $request)
    {
        $classes = SchoolClass::orderedByLevel()->get();
        $assessments = collect();

        if ($request->filled('section_id')) {
            $query = CbcAssessment::with(['subject', 'section.schoolClass'])
                ->where('section_id', $request->section_id)
                ->orderByDesc('assessment_date');

            if ($request->filled('subject_id')) {
                $query->where('subject_id', $request->subject_id);
            }

            $assessments = $query->get();
        }

        return view('school.cbc.assessments.index', compact('classes', 'assessments'));
    }

    public function create()
    {
        $classes = SchoolClass::orderedByLevel()->get();
        $subjects = Subject::orderBy('name')->get();

        return view('school.cbc.assessments.create', compact('classes', 'subjects'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'subject_id' => 'required|exists:subjects,id',
            'assessment_name' => 'required|string|max:255',
            'assessment_date' => 'required|date',
            'task_type' => 'required|string|max:100',
            'max_rating' => 'required|integer|min:1|max:10',
        ]);

        $validated['staff_id'] = Auth::user()->staff?->id;

        CbcAssessment::create($validated);

        return redirect()->route('school.cbc.assessments.index')
            ->with('success', 'Assessment created successfully.');
    }

    public function gradeView(Request $request, CbcAssessment $assessment)
    {
        $assessment->load(['subject', 'section.schoolClass']);

        // Get strands and sub-strands for this subject
        $strands = CbcStrand::where('subject_id', $assessment->subject_id)
            ->with('subStrands')
            ->get();

        $allSubStrands = $strands->flatMap->subStrands;
        $activeSubStrandId = $request->query('sub_strand_id', $allSubStrands->first()?->id);
        $activeSubStrand = $allSubStrands->firstWhere('id', $activeSubStrandId) ?: $allSubStrands->first();

        // Entering scores is a roster job; reading back a closed year's assessment is a
        // register job — the students being graded that year have since been promoted
        // or have left, and a past score sheet missing them is simply wrong.
        $currentSession = app(\App\Services\Academic\AcademicYearService::class)->current();

        $students = (\App\Support\AcademicContext::isHistorical()
                ? Student::onRegister($currentSession->id)
                : Student::onRoster($currentSession->id))
            ->where(Student::ENROLLMENT_ALIAS . '.section_id', $assessment->section_id)
            ->orderBy('students.first_name')
            ->get()
            ->filter(fn(Student $s) => $s->takesSubject($assessment->subject_id));

        // Get existing records for this specific sub-strand
        $existingRecords = CbcAssessmentRecord::where('cbc_assessment_id', $assessment->id)
            ->where('cbc_sub_strand_id', $activeSubStrand?->id)
            ->get()
            ->keyBy('student_id');

        return view('school.cbc.assessments.grade', compact(
            'assessment', 'strands', 'students', 'existingRecords', 'activeSubStrand'
        ));
    }

    public function storeMarks(Request $request, CbcAssessment $assessment)
    {
        $validated = $request->validate([
            'records' => 'required|array',
            'records.*.student_id' => 'required|exists:students,id',
            'records.*.sub_strand_id' => 'required|exists:cbc_sub_strands,id',
            'records.*.rating' => 'nullable|integer|min:0|max:' . $assessment->max_rating,
            'records.*.teacher_comment' => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($validated, $assessment, $request) {
            foreach ($validated['records'] as $index => $record) {
                $rating = $record['rating'] ?? null;
                $comment = $record['teacher_comment'] ?? null;

                if ($rating === null && empty($comment)) {
                    continue;
                }

                CbcAssessmentRecord::updateOrCreate(
                    [
                        'cbc_assessment_id' => $assessment->id,
                        'cbc_sub_strand_id' => $record['sub_strand_id'],
                        'student_id' => $record['student_id'],
                    ],
                    [
                        'rating' => $rating,
                        'teacher_comment' => $comment,
                    ]
                );

                // Handle portfolio file upload if present
                $fileKey = "records.{$index}.portfolio_file";
                if ($request->hasFile($fileKey)) {
                    $file = $request->file($fileKey);
                    $path = $file->store('cbc-portfolios/' . $assessment->school_id, 'public');

                    CbcPortfolio::create([
                        'student_id' => $record['student_id'],
                        'cbc_assessment_id' => $assessment->id,
                        'cbc_sub_strand_id' => $record['sub_strand_id'],
                        'file_path' => $path,
                        'file_type' => $file->getClientOriginalExtension(),
                        'caption' => $file->getClientOriginalName(),
                    ]);
                }
            }
        });

        return redirect()->back()->with('success', 'Marks saved successfully.');
    }
}

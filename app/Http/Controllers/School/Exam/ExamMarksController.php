<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\ExamMark;
use App\Models\ExamMarkDistribution;
use App\Models\AcademicSession;
use App\Models\Timetable; // <-- Import the Timetable model
use App\Support\AcademicContext;
use Illuminate\Support\Facades\Auth;

class ExamMarksController extends Controller
{
    /**
     * The session the user is actually working in: the AcademicContext override
     * when one is set (multi-session support), otherwise the `is_current` session.
     */
    private function workingSession(): ?AcademicSession
    {
        return ($sid = AcademicContext::getSessionId())
            ? AcademicSession::find($sid)
            : AcademicSession::where('is_current', true)->first();
    }

    /**
     * Display the marks entry form.
     */
    public function entry(Request $request)
    {
        $user = Auth::user();
        $exams = Exam::forSession(\App\Support\AcademicContext::effectiveId())->get();
        $sections = collect();
        $subjects = collect();

        $selectedExamId = $request->input('exam_id');
        $selectedClassId = $request->input('class_id');
        $selectedSectionId = $request->input('section_id');
        $selectedSubjectId = $request->input('subject_id');
        // Show filter for the grid (full register incl. promoted, or active only).
        $enrollmentScope = $request->input('enrollment_scope') === 'active' ? 'active' : 'register';

        $classesQuery = SchoolClass::orderedByLevel();
        if ($user->user_type === 'teacher' && $user->staff) {
            $classesQuery->whereIn('id', $user->staff->getAllottedClassIds());
        }
        $classes = $classesQuery->get();

        if ($selectedClassId) {
            $sectionsQuery = Section::where('school_class_id', $selectedClassId);
            if ($user->user_type === 'teacher' && $user->staff) {
                $sectionsQuery->whereIn('id', $user->staff->getGradableSectionIds());
            }
            $sections = $sectionsQuery->get();
        }

        if ($selectedSectionId) {
            // Fetch subjects based on the selected section and teacher assignments.
            // A section in-charge / class coordinator gets every subject of the
            // section; reading the timetable alone left them with an empty
            // dropdown whenever they had no period of their own.
            if ($user->user_type === 'teacher' && $user->staff) {
                $subjectIds = $user->staff->getGradableSubjectIdsForSection((int) $selectedSectionId);

                if ($subjectIds === null) {
                    $subjects = Subject::whereHas('schoolClasses', function ($q) use ($selectedClassId) {
                        $q->where('school_classes.id', $selectedClassId);
                    })->get();
                } else {
                    $timetabledIds = Timetable::where('staff_id', $user->staff->id)
                        ->where('section_id', $selectedSectionId)
                        ->pluck('subject_id');

                    $subjects = Subject::whereIn('id', $subjectIds->merge($timetabledIds)->unique())->get();
                }
            } else {
                // For admin/others, get subjects assigned to this class
                $subjects = Subject::whereHas('schoolClasses', function ($q) use ($selectedClassId) {
                    $q->where('school_classes.id', $selectedClassId);
                })->get();
            }
        }

        $distributions = collect();
        if ($selectedExamId && $selectedClassId && $selectedSubjectId) {
            $distributions = ExamMarkDistribution::with('examType')
                ->where('exam_id', $selectedExamId)
                ->where('school_class_id', $selectedClassId)
                ->where('subject_id', $selectedSubjectId)
                ->get();
        }

        // Finalisation state for the selected exam-class-subject.
        $isLocked    = $distributions->isNotEmpty() && $distributions->whereNotNull('locked_at')->isNotEmpty();
        $isSubmitted = $distributions->isNotEmpty() && $distributions->whereNotNull('submitted_at')->isNotEmpty();
        $canLock     = $user->can('exam.marks.lock');
        $isTeacher   = $user->user_type === 'teacher';

        return view('school.exams.marks.entry', compact(
            'exams',
            'classes',
            'sections',
            'subjects',
            'distributions',
            'selectedExamId',
            'selectedClassId',
            'selectedSectionId',
            'selectedSubjectId',
            'enrollmentScope',
            'isLocked',
            'isSubmitted',
            'canLock',
            'isTeacher'
        ));
    }

    /**
     * Whether a teacher is allowed to touch a given distribution: they must
     * either supervise a section of that class (class coordinator / section
     * in-charge) or actually teach that subject in it.
     *
     * The timetable alone is not enough: an appointed section in-charge is
     * responsible for their section's marks whether or not they hold a period.
     */
    private function teacherCanAccessDistribution(\App\Models\Staff $staff, ExamMarkDistribution $dist): bool
    {
        $sectionIds = Section::where('school_class_id', $dist->school_class_id)->pluck('id');

        if ($staff->getSupervisedSectionIds()->intersect($sectionIds)->isNotEmpty()) {
            return true;
        }

        if (Timetable::where('staff_id', $staff->id)
            ->where('subject_id', $dist->subject_id)
            ->whereIn('section_id', $sectionIds)
            ->exists()) {
            return true;
        }

        return \Illuminate\Support\Facades\DB::table('section_subject_staff')
            ->where('staff_id', $staff->id)
            ->where('subject_id', $dist->subject_id)
            ->whereIn('section_id', $sectionIds)
            ->exists();
    }

    /**
     * Server-side DataTables source for student marks.
     */
    public function marksData(Request $request)
    {
        $examId = $request->exam_id;
        $classId = $request->class_id;
        $sectionId = $request->section_id;
        $subjectId = $request->subject_id;

        if (!$examId || !$classId || !$sectionId || !$subjectId) {
            return datatables()->of(collect())->make(true);
        }

        $currentSession = $this->workingSession();
        if (!$currentSession) {
            return datatables()->of(collect())->make(true);
        }

        $distributions = ExamMarkDistribution::with('examType')
            ->where('exam_id', $examId)
            ->where('school_class_id', $classId)
            ->where('subject_id', $subjectId)
            ->get();

        // Read-only when finalised (everyone) or when a teacher has submitted.
        $user = Auth::user();
        $readonly = $distributions->whereNotNull('locked_at')->isNotEmpty()
            || ($user->user_type === 'teacher' && $distributions->whereNotNull('submitted_at')->isNotEmpty());

        // The session's register MINUS anyone whose exit is recorded. Not
        // onRoster(): with a past session pinned every pupil reads as `promoted`,
        // and a roster query would render an empty grid just when you came to fix
        // an old mark. withoutExited() drops only the leavers.
        $enr = Student::ENROLLMENT_ALIAS;

        // Default to the full register so a promoted class's marks can still be
        // entered; 'active' narrows to currently-studying pupils only.
        $activeOnly = $request->input('enrollment_scope') === 'active';

        $students = Student::onRegister($currentSession->id)
            ->withoutExited()
            ->when($activeOnly, fn ($q) => $q->currentlyStudyingOnly())
            ->with(['examMarks' => function ($q) use ($distributions) {
                $q->whereIn('exam_mark_distribution_id', $distributions->pluck('id'));
            }])
            ->where("{$enr}.school_class_id", $classId)
            ->where("{$enr}.section_id", $sectionId);

        // If this is an ELECTIVE subject, don't invite the teacher to key marks for
        // pupils who never chose it. A pupil is kept when they either explicitly
        // took this elective, OR have no elective choice recorded at all (so a class
        // that never used Assign Electives still shows its whole section — unchanged).
        $subject = \App\Models\Subject::find($subjectId);
        if ($subject && $subject->type === 'elective') {
            $sessionId = $currentSession->id;
            $students->where(function ($q) use ($subjectId, $sessionId) {
                $q->whereExists(function ($sub) use ($subjectId, $sessionId) {
                    $sub->from('student_elective_subjects')
                        ->whereColumn('student_elective_subjects.student_id', 'students.id')
                        ->where('subject_id', $subjectId)
                        ->where('academic_session_id', $sessionId);
                })->orWhereNotExists(function ($sub) use ($sessionId) {
                    $sub->from('student_elective_subjects')
                        ->whereColumn('student_elective_subjects.student_id', 'students.id')
                        ->where('academic_session_id', $sessionId);
                });
            });
        }

        $dt = datatables()->eloquent($students)
            ->addColumn('student_info', function ($student) {
                // Flag pupils who have been promoted / passed out of this class so a
                // teacher never mistakes them for a current one while entering marks.
                $badge = '';
                if ($lbl = $student->enrollmentStatusLabel()) {
                    $badge = ' <span class="badge badge-' . $student->enrollmentStatusBadgeColor() . '" '
                        . 'title="' . e($lbl) . ' out of this class; marks for this session can still be entered.">'
                        . e($lbl) . '</span>';
                }
                return '<strong>' . e($student->full_name) . '</strong>' . $badge
                    . '<br><small class="text-muted">Roll: ' . e($student->roll_no) . ' | Adm: ' . e($student->admission_no) . '</small>';
            })
            ->orderColumn('student_info', 'CAST(students.roll_no AS UNSIGNED) $1');

        $rawCols = ['student_info'];

        foreach ($distributions as $dist) {
            $colName = 'dist_' . $dist->id;
            $rawCols[] = $colName;

            $dt->addColumn($colName, function ($student) use ($dist, $readonly) {
                // Use the loaded collection instead of querying database in a loop
                $mark = $student->examMarks
                    ->where('exam_mark_distribution_id', $dist->id)
                    ->first();

                $val = $mark ? $mark->marks_obtained : '';
                $isAbsent = $mark && $mark->attendance_status === 'absent';
                $uid = $student->id . '-' . $dist->id;

                $html  = '<input type="number" step="0.01" class="form-control form-control-sm mark-input" ';
                $html .= 'data-student-id="' . $student->id . '" data-dist-id="' . $dist->id . '" ';
                $html .= 'value="' . $val . '" max="' . $dist->max_marks . '" ';
                $html .= (($isAbsent || $readonly) ? 'disabled ' : '') . 'style="width:80px;display:inline-block">';
                $html .= '<div class="custom-control custom-checkbox mt-1">';
                $html .= '<input type="checkbox" class="custom-control-input absent-check" id="abs-' . $uid . '" ';
                $html .= 'data-student-id="' . $student->id . '" data-dist-id="' . $dist->id . '" ';
                $html .= ($isAbsent ? 'checked ' : '') . ($readonly ? 'disabled ' : '') . '>';
                $html .= '<label class="custom-control-label" for="abs-' . $uid . '"><small>Absent</small></label>';
                $html .= '</div>';
                return $html;
            });
        }

        return $dt->rawColumns($rawCols)->make(true);
    }

    /**
     * AJAX save for individual marks.
     */
    public function saveAjax(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'distribution_id' => 'required|exists:exam_mark_distributions,id',
            'marks_obtained' => 'nullable|numeric|min:0',
            'attendance' => 'required|in:present,absent',
        ]);

        $user = Auth::user();
        $schoolId = $user->school_id;

        // Verify both entities belong to this school — prevents cross-school tampering
        $dist = ExamMarkDistribution::where('school_id', $schoolId)
            ->findOrFail($request->distribution_id);

        $student = \App\Models\Student::where('school_id', $schoolId)
            ->findOrFail($request->student_id);

        // Finalised marks are read-only until an admin unlocks them.
        if ($dist->locked_at) {
            return response()->json(['message' => 'These marks have been finalised and locked. Ask an administrator to unlock them before editing.'], 423);
        }

        // RBAC: a teacher may only edit subjects they actually teach in that class,
        // and only until they have submitted (after which an admin must reopen).
        if ($user->user_type === 'teacher') {
            if (!$user->staff || !$this->teacherCanAccessDistribution($user->staff, $dist)) {
                return response()->json(['message' => 'You are not assigned to enter marks for this ' . term('class', lower: true) . '/' . term('subject', lower: true) . '.'], 403);
            }
            if ($dist->submitted_at) {
                return response()->json(['message' => 'You have already submitted these marks. Ask an administrator to reopen them.'], 423);
            }
        }

        if ($request->attendance === 'present' && $request->marks_obtained > $dist->max_marks) {
            return response()->json(['message' => 'Marks cannot exceed ' . $dist->max_marks], 422);
        }

        ExamMark::updateOrCreate(
            [
                'student_id' => $student->id,
                'exam_mark_distribution_id' => $dist->id,
            ],
            [
                'school_id' => $schoolId,
                'marks_obtained' => $request->attendance === 'absent' ? null : $request->marks_obtained,
                'attendance_status' => $request->attendance,
            ]
        );

        return response()->json(['success' => true]);
    }

    /**
     * Teacher submits marks for an exam-class-subject for review. After this the
     * marks are read-only for the teacher until an admin reopens (unlocks) them.
     */
    public function submit(Request $request)
    {
        $request->validate([
            'exam_id'    => 'required|exists:exams,id',
            'class_id'   => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
        ]);

        $user = Auth::user();
        $dists = $this->scopedDistributions($request);

        if ($dists->isEmpty()) {
            return back()->with('error', 'No marks structure found for this selection.');
        }
        if ($dists->whereNotNull('locked_at')->isNotEmpty()) {
            return back()->with('error', 'These marks are already finalised and locked.');
        }
        if ($user->user_type === 'teacher'
            && (!$user->staff || !$this->teacherCanAccessDistribution($user->staff, $dists->first()))) {
            return back()->with('error', 'You are not assigned to submit marks for this class/subject.');
        }

        ExamMarkDistribution::whereIn('id', $dists->pluck('id'))
            ->update(['submitted_at' => now(), 'submitted_by' => $user->id]);

        return back()->with('success', 'Marks submitted for review. They are now read-only for you; an administrator can finalise them.');
    }

    /**
     * Admin finalises (locks) marks for an exam-class-subject. Requires
     * exam.marks.lock (enforced on the route). Locked marks are read-only for all.
     */
    public function lock(Request $request)
    {
        $request->validate([
            'exam_id'    => 'required|exists:exams,id',
            'class_id'   => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
        ]);

        $dists = $this->scopedDistributions($request);
        if ($dists->isEmpty()) {
            return back()->with('error', 'No marks structure found for this selection.');
        }

        ExamMarkDistribution::whereIn('id', $dists->pluck('id'))
            ->update(['locked_at' => now(), 'locked_by' => Auth::id()]);

        return back()->with('success', 'Marks have been finalised and locked.');
    }

    /**
     * Admin unlocks (reopens) marks for editing. Requires exam.marks.lock.
     * Also clears the teacher "submitted" flag so entry can resume. Audited.
     */
    public function unlock(Request $request)
    {
        $request->validate([
            'exam_id'    => 'required|exists:exams,id',
            'class_id'   => 'required|exists:school_classes,id',
            'subject_id' => 'required|exists:subjects,id',
        ]);

        $dists = $this->scopedDistributions($request);
        if ($dists->isEmpty()) {
            return back()->with('error', 'No marks structure found for this selection.');
        }

        ExamMarkDistribution::whereIn('id', $dists->pluck('id'))
            ->update(['locked_at' => null, 'locked_by' => null, 'submitted_at' => null, 'submitted_by' => null]);

        \Illuminate\Support\Facades\Log::info('Exam marks unlocked', [
            'user_id'    => Auth::id(),
            'school_id'  => Auth::user()->school_id,
            'exam_id'    => $request->exam_id,
            'class_id'   => $request->class_id,
            'subject_id' => $request->subject_id,
        ]);

        return back()->with('success', 'Marks unlocked and reopened for editing.');
    }

    /** Distributions for the requested exam-class-subject, scoped to the school. */
    private function scopedDistributions(Request $request)
    {
        return ExamMarkDistribution::where('school_id', Auth::user()->school_id)
            ->where('exam_id', $request->exam_id)
            ->where('school_class_id', $request->class_id)
            ->where('subject_id', $request->subject_id)
            ->get();
    }

    /**
     * AJAX endpoint to get subjects for a class/section.
     */
    public function getSubjects(Request $request)
    {
        $user = Auth::user();
        $classId = $request->class_id;
        $sectionId = $request->section_id;

        if (!$classId || !$sectionId) {
            return response()->json([]);
        }

        if ($user->user_type === 'teacher' && $user->staff) {
            $teacherSubjectIds = Timetable::where('staff_id', $user->staff->id)
                ->where('section_id', $sectionId)
                ->pluck('subject_id')
                ->unique();
            $subjects = Subject::whereIn('id', $teacherSubjectIds)->get(['id', 'name', 'subject_code']);
        } else {
            $subjects = Subject::whereHas('schoolClasses', function ($q) use ($classId) {
                $q->where('school_classes.id', $classId);
            })->get(['id', 'name', 'subject_code']);
        }

        return response()->json($subjects);
    }

    /**
     * Download an Excel template pre-filled with students for bulk marks entry.
     */
    public function exportTemplate(Request $request)
    {
        $request->validate([
            'exam_id' => 'required|exists:exams,id',
            'class_id' => 'required|exists:school_classes,id',
            'section_id' => 'required|exists:sections,id',
            'subject_id' => 'required|exists:subjects,id',
        ]);

        $session = $this->workingSession();

        if (!$session) {
            return response()->json(['error' => 'No active academic session found.'], 422);
        }

        try {
            $includeMarks = $request->boolean('include_marks', false);
            $service = new \App\Services\MarksExcelService();
            $path = $service->exportTemplate(
                (int) $request->exam_id,
                (int) $request->class_id,
                (int) $request->section_id,
                (int) $request->subject_id,
                $session->id,
                $includeMarks
            );

            $filename = $includeMarks ? 'marks_export.xlsx' : 'marks_template.xlsx';

            return response()->download($path, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Import marks from an uploaded Excel file.
     */
    public function importMarks(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls|max:10240',
        ]);

        $path = $request->file('file')->store('temp');
        $absolutePath = \Illuminate\Support\Facades\Storage::disk('local')->path($path);

        try {
            $service = new \App\Services\MarksExcelService();
            $result = $service->importMarks($absolutePath);

            if (!empty($result['errors'])) {
                return response()->json([
                    'success' => true,
                    'message' => "{$result['success']} marks saved. {$this->countLabel(count($result['errors']), 'error')} found.",
                    'errors' => $result['errors'],
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => "{$result['success']} marks imported successfully.",
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function countLabel(int $count, string $singular): string
    {
        return $count . ' ' . ($count === 1 ? $singular : $singular . 's');
    }
}

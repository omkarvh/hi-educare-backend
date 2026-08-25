<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Osm;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\ExamType;
use App\Models\OsmAnswerSheet;
use App\Models\OsmEvaluatorAssignment;
use App\Models\OsmMark;
use App\Models\OsmQuestion;
use App\Models\OsmSession;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Student;
use App\Models\StudentSession;
use App\Models\Subject;
use App\Services\Osm\ExamMarksSync;
use App\Support\AcademicContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OsmSessionController extends Controller
{
    public function index(Request $request): View
    {
        $query = OsmSession::with(['schoolClass', 'section', 'subject'])
            ->withCount('answerSheets')
            ->withCount(['answerSheets as evaluated_sheets_count' => fn ($q) => $q->whereIn('status', ['evaluated', 'moderation', 'finalized'])]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('class_id')) {
            $query->where('school_class_id', $request->class_id);
        }

        $sessions = $query->orderByDesc('created_at')->paginate(20)->withQueryString();
        $classes = SchoolClass::orderedByLevel()->get();

        return view('school.osm.sessions.index', compact('sessions', 'classes'));
    }

    public function create(): View
    {
        return view('school.osm.sessions.create', $this->formData(new OsmSession([
            'allow_annotations' => true,
            'anonymous_mode' => false,
            'status' => 'draft',
        ])));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSession($request);
        $validated['academic_session_id'] = $this->resolveSessionId();
        $validated['created_by'] = optional(auth()->user())->id;
        $validated['status'] = 'draft';

        $session = OsmSession::create($validated);

        return redirect()
            ->route('school.osm.sessions.show', $session)
            ->with('success', 'Evaluation session created. Now configure the question paper and upload answer sheets.');
    }

    public function show(OsmSession $session): View
    {
        $session->load(['schoolClass', 'section', 'subject', 'exam', 'examType', 'questions']);

        $sheets = $session->answerSheets()
            ->with(['student:id,first_name,middle_name,last_name,roll_no,admission_no', 'assignedEvaluator.user'])
            ->orderBy('id')
            ->paginate(50);

        $evaluators = Staff::with('user')
            ->join('users', 'staff.user_id', '=', 'users.id')
            ->orderBy('users.name')
            ->select('staff.*')
            ->get();
        $assignments = $session->evaluatorAssignments()->with('staff.user')->get();

        // Students enrolled in this session's class/section (for the upload mapper).
        $studentIds = StudentSession::query()
            ->when($session->academic_session_id, fn ($q) => $q->where('academic_session_id', $session->academic_session_id))
            ->when($session->school_class_id, fn ($q) => $q->where('school_class_id', $session->school_class_id))
            ->when($session->section_id, fn ($q) => $q->where('section_id', $session->section_id))
            ->pluck('student_id')->unique();
        $students = Student::whereIn('id', $studentIds)
            ->whereOnRoster($session->academic_session_id)
            ->orderByRaw('CAST(roll_no AS UNSIGNED), roll_no')->orderBy('first_name')
            ->get(['id', 'first_name', 'middle_name', 'last_name', 'roll_no', 'admission_no']);

        $summary = [
            'sheets'    => $session->answerSheets()->count(),
            'pending'   => $session->answerSheets()->whereIn('status', ['pending', 'assigned', 'evaluating'])->count(),
            'evaluated' => $session->answerSheets()->whereIn('status', ['evaluated', 'moderation', 'finalized'])->count(),
            'questions' => $session->questions()->count(),
            'maxMarks'  => (float) $session->questions()->sum('max_marks'),
        ];

        return view('school.osm.sessions.show', compact('session', 'sheets', 'evaluators', 'assignments', 'summary', 'students'));
    }

    public function edit(OsmSession $session): View
    {
        return view('school.osm.sessions.edit', $this->formData($session));
    }

    public function update(Request $request, OsmSession $session): RedirectResponse
    {
        $validated = $this->validateSession($request, true);
        $session->update($validated);

        return redirect()
            ->route('school.osm.sessions.show', $session)
            ->with('success', 'Session updated.');
    }

    public function destroy(OsmSession $session): RedirectResponse
    {
        // Cascade deletes questions/sheets/pages/marks; orphaned files are cleaned by
        // the per-sheet deleting hook (see Phase-1 note) — here we sweep the folder.
        \Illuminate\Support\Facades\Storage::disk('local')
            ->deleteDirectory("osm/{$session->school_id}/{$session->id}");

        $session->delete();

        return redirect()
            ->route('school.osm.sessions.index')
            ->with('success', 'Session deleted.');
    }

    /**
     * Upsert the question-paper structure for a session.
     *
     * Unlike a naive delete-and-recreate (which would silently cascade-wipe every
     * mark the moment an admin tweaks a typo mid-evaluation), this updates rows
     * in place by id, inserts new ones, and only deletes questions that carry NO
     * marks. Removing a question that already has marks is refused with a clear
     * message so scores are never destroyed by accident.
     */
    public function configureQuestions(Request $request, OsmSession $session): RedirectResponse
    {
        $data = $request->validate([
            'questions'                   => ['required', 'array', 'min:1'],
            'questions.*.id'              => ['nullable', 'integer'],
            'questions.*.question_number' => ['required', 'string', 'max:50'],
            'questions.*.question_label'  => ['nullable', 'string', 'max:255'],
            'questions.*.question_text'   => ['nullable', 'string', 'max:65000'],
            'questions.*.max_marks'       => ['required', 'numeric', 'min:0', 'max:9999'],
            'questions.*.is_compulsory'   => ['nullable', 'boolean'],
        ]);

        // Existing question ids that actually belong to this session.
        $existingIds = $session->questions()->pluck('id');
        // Ids the form is keeping (only those that resolve to this session).
        $submittedIds = collect($data['questions'])
            ->pluck('id')->filter()->map(fn ($id) => (int) $id)
            ->intersect($existingIds)->values();

        // Questions the admin dropped from the form.
        $removedIds = $existingIds->diff($submittedIds);
        // Of those, which already carry marks? Removing them would destroy scores.
        $protectedIds = $removedIds->isEmpty() ? collect() : OsmMark::query()
            ->whereIn('osm_question_id', $removedIds)
            ->whereNotNull('marks_awarded')
            ->pluck('osm_question_id')->unique();

        if ($protectedIds->isNotEmpty()) {
            $labels = $session->questions()->whereIn('id', $protectedIds)
                ->pluck('question_number')->implode(', ');

            return back()
                ->withInput()
                ->with('error', "Cannot remove question(s) {$labels} — they already have marks. "
                    . 'Reset those marks first, or keep the question in the paper.');
        }

        DB::transaction(function () use ($session, $data, $removedIds) {
            if ($removedIds->isNotEmpty()) {
                $session->questions()->whereIn('id', $removedIds)->delete();
            }

            $sort = 1;
            foreach ($data['questions'] as $q) {
                $attrs = [
                    'school_id'       => $session->school_id,
                    'osm_session_id'  => $session->id,
                    'question_number' => $q['question_number'],
                    'question_label'  => $q['question_label'] ?? null,
                    'question_text'   => $this->sanitizeQuestionHtml($q['question_text'] ?? null),
                    'max_marks'       => $q['max_marks'],
                    'is_compulsory'   => !empty($q['is_compulsory']),
                    'sort_order'      => $sort++,
                ];

                $id = !empty($q['id']) ? (int) $q['id'] : null;
                if ($id && $session->questions()->whereKey($id)->exists()) {
                    $session->questions()->whereKey($id)->update($attrs);
                } else {
                    OsmQuestion::create($attrs);
                }
            }

            // Keep total_marks in sync with the paper.
            $session->update(['total_marks' => (float) $session->questions()->sum('max_marks')]);
        });

        return back()->with('success', 'Question paper saved.');
    }

    /**
     * Light sanitisation of Summernote HTML — strips <script>/<style>/<iframe>
     * and inline event handlers. The project has no HTMLPurifier (the exam
     * question bank stores raw editor HTML); this is a pragmatic guard against
     * the obvious stored-XSS vectors while keeping formatting/images.
     */
    private function sanitizeQuestionHtml(?string $html): ?string
    {
        if ($html === null || trim(strip_tags($html)) === '' && !str_contains($html, '<img')) {
            return null;
        }

        $html = preg_replace('#<\s*(script|style|iframe|object|embed)\b[^>]*>.*?<\s*/\s*\1\s*>#is', '', $html);
        $html = preg_replace('#\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html);
        $html = preg_replace('#(href|src)\s*=\s*("|\')\s*javascript:[^"\']*\2#i', '$1=$2#$2', $html);

        return $html;
    }

    /**
     * Assign evaluators to the session and round-robin distribute the currently
     * unassigned answer sheets among them.
     */
    public function assignEvaluators(Request $request, OsmSession $session): RedirectResponse
    {
        $data = $request->validate([
            'staff_ids'   => ['required', 'array', 'min:1'],
            'staff_ids.*' => [Rule::exists('staff', 'id')->where('school_id', auth()->user()->school_id)],
        ]);

        $staffIds = array_values(array_unique($data['staff_ids']));

        DB::transaction(function () use ($session, $staffIds) {
            // Distribute only unassigned/pending sheets (don't disturb in-progress work).
            $unassigned = $session->answerSheets()
                ->whereNull('assigned_evaluator_id')
                ->where('status', 'pending')
                ->orderBy('id')
                ->pluck('id')
                ->all();

            $now = now();
            $i = 0;
            foreach ($unassigned as $sheetId) {
                $staffId = $staffIds[$i % count($staffIds)];
                OsmAnswerSheet::where('id', $sheetId)->update([
                    'assigned_evaluator_id' => $staffId,
                    'assigned_at'           => $now,
                    'status'                => 'assigned',
                ]);
                $i++;
            }

            // Upsert assignment rows with fresh counts.
            foreach ($staffIds as $staffId) {
                $assignedCount = $session->answerSheets()->where('assigned_evaluator_id', $staffId)->count();
                $completedCount = $session->answerSheets()
                    ->where('assigned_evaluator_id', $staffId)
                    ->whereIn('status', ['evaluated', 'moderation', 'finalized'])
                    ->count();

                OsmEvaluatorAssignment::updateOrCreate(
                    ['osm_session_id' => $session->id, 'staff_id' => $staffId],
                    [
                        'school_id'       => $session->school_id,
                        'assigned_count'  => $assignedCount,
                        'completed_count' => $completedCount,
                        'status'          => $completedCount >= $assignedCount && $assignedCount > 0 ? 'completed' : 'assigned',
                        'assigned_at'     => $now,
                    ]
                );
            }

            if ($session->status === 'ready') {
                $session->update(['status' => 'evaluating']);
            }
        });

        return back()->with('success', 'Evaluators assigned and papers distributed.');
    }

    /**
     * Push finalized OSM scores into the report-card pipeline (exam_marks),
     * resolving/creating the matching ExamMarkDistribution. Opt-in per session.
     */
    public function syncMarks(OsmSession $session, ExamMarksSync $sync): RedirectResponse
    {
        $result = $sync->sync($session);

        if (!$result['ok']) {
            return back()->with('error', match ($result['reason']) {
                'disabled'           => 'Enable "Sync to report card" in this session first.',
                'missing_mapping'    => 'To sync, the session must have a linked Exam, Exam Type, Class and Subject.',
                'no_finalized_sheets' => 'No finalized papers to sync yet.',
                default              => 'Sync could not be completed.',
            });
        }

        return back()->with('success', "Synced {$result['synced']} score(s) to the report card.");
    }

    // ------------------------------------------------------------------

    private function formData(OsmSession $session): array
    {
        return [
            'session'   => $session,
            'classes'   => SchoolClass::orderedByLevel()->get(),
            'subjects'  => Subject::orderBy('name')->get(['id', 'name', 'subject_code']),
            'exams'     => Exam::query()
                // Effective-session exams + the exam already linked to this
                // OSM session (keeps historical sessions editable).
                ->when(\App\Support\AcademicContext::effectiveId(), fn ($q, $sessionId) => $q
                    ->where(function ($w) use ($sessionId, $session) {
                        $w->where('academic_session_id', $sessionId);
                        if ($session->exam_id) {
                            $w->orWhere('id', $session->exam_id);
                        }
                    }))
                ->orderByDesc('id')
                ->get(['id', 'name']),
            'examTypes' => ExamType::orderBy('name')->get(['id', 'name']),
        ];
    }

    private function validateSession(Request $request, bool $isUpdate = false): array
    {
        $rules = [
            'title'             => ['required', 'string', 'max:255'],
            'exam_id'           => ['nullable', $this->scopedExists('exams')],
            'exam_type_id'      => ['nullable', $this->scopedExists('exam_types')],
            'school_class_id'   => ['required', $this->scopedExists('school_classes')],
            'section_id'        => ['nullable', $this->scopedExists('sections')],
            'subject_id'        => ['required', $this->scopedExists('subjects')],
            'total_marks'       => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'evaluation_deadline' => ['nullable', 'date'],
            'allow_annotations' => ['nullable', 'boolean'],
            'anonymous_mode'    => ['nullable', 'boolean'],
            'moderation_level'  => ['nullable', 'integer', 'in:0,1,2'],
            'sync_to_report_card' => ['nullable', 'boolean'],
            'publish_to_parent' => ['nullable', 'boolean'],
        ];

        if ($isUpdate) {
            $rules['status'] = ['required', Rule::in(['draft', 'uploading', 'ready', 'evaluating', 'moderation', 'completed', 'archived'])];
        }

        $validated = $request->validate($rules);
        $validated['total_marks'] = $validated['total_marks'] ?? 0;
        $validated['allow_annotations'] = $request->boolean('allow_annotations');
        $validated['anonymous_mode'] = $request->boolean('anonymous_mode');
        $validated['moderation_level'] = (int) ($validated['moderation_level'] ?? 0);
        $validated['sync_to_report_card'] = $request->boolean('sync_to_report_card');
        $validated['publish_to_parent'] = $request->boolean('publish_to_parent');

        return $validated;
    }

    private function scopedExists(string $table)
    {
        return Rule::exists($table, 'id')->where('school_id', auth()->user()->school_id);
    }

    private function resolveSessionId(): ?int
    {
        return AcademicContext::getSessionId()
            ?? optional(AcademicSession::where('is_current', true)->first())->id;
    }
}

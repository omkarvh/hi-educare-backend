<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Lesson;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\LessonPlan;
use App\Models\LessonPlanSetting;
use App\Models\LessonPlanTopic;
use App\Models\SchoolClass;
use App\Models\Staff;
use App\Models\Subject;
use App\Models\Syllabus;
use App\Models\Timetable;
use App\Services\LessonPlan\LessonPlanWorkflow;
use App\Support\AcademicContext;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LessonPlanController extends Controller
{
    /** Pedagogy option lists — JSON-stored, so extending these needs no migration. */
    public const METHODS = [
        'lecture'       => 'Lecture',
        'activity'      => 'Activity',
        'demonstration' => 'Demonstration',
        'discussion'    => 'Discussion',
        'group_work'    => 'Group work',
        'audio_visual'  => 'Audio-visual',
        'experiment'    => 'Experiment / Lab',
    ];

    public const AIDS = [
        'textbook'      => 'Textbook',
        'projector'     => 'Projector',
        'smart_board'   => 'Smart board',
        'lab_equipment' => 'Lab equipment',
        'charts'        => 'Charts / Models',
        'worksheets'    => 'Worksheets',
        'digital'       => 'Digital content',
    ];

    // ---- RBAC helpers (mirrors ClassworkController) --------------------------

    /** Staff record when the user is a teacher restricted to their own rows; null for admins. */
    private function restrictedStaff(): ?Staff
    {
        $user = Auth::user();
        return ($user->user_type === 'teacher' && $user->staff) ? $user->staff : null;
    }

    /** Classes the user may pick — all for admins, only allotted for teachers. */
    private function selectableClasses(?Staff $staff)
    {
        // Order by id = creation order = correct educational sequence (Nursery, KG, …).
        if ($staff) {
            return SchoolClass::whereIn('id', $staff->getAllottedClassIds())->orderedByLevel()->get();
        }
        return SchoolClass::orderedByLevel()->get();
    }

    /** Abort if a restricted teacher touches another teacher's plan. */
    private function authorizeOwnership(LessonPlan $plan): void
    {
        $staff = $this->restrictedStaff();
        if ($staff && (int) $plan->staff_id !== (int) $staff->id) {
            abort(403, 'You can only manage your own lesson plans.');
        }
    }

    /** A plan is editable while draft/rejected, or always for admins (unless a school allows post-submit edits). */
    private function isEditable(LessonPlan $plan): bool
    {
        if (!$this->restrictedStaff()) {
            return true; // admin
        }
        if (in_array($plan->status, ['draft', 'rejected'], true)) {
            return true;
        }
        return (bool) optional($this->settings())->allow_edit_after_submit;
    }

    private function settings(): ?LessonPlanSetting
    {
        return LessonPlanSetting::where('school_id', Auth::user()->school_id)->first();
    }

    private function resolveSessionId(): ?int
    {
        return AcademicContext::getSessionId()
            ?? optional(AcademicSession::where('is_current', true)->first())->id;
    }

    // ---- CRUD ----------------------------------------------------------------

    public function index(Request $request): View
    {
        $staff = $this->restrictedStaff();

        $query = LessonPlan::with(['schoolClass', 'section', 'subject', 'staff.user'])
            ->withCount('topics')
            ->when($staff, fn ($q) => $q->where('staff_id', $staff->id));

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('class_id')) {
            $query->where('school_class_id', $request->class_id);
        }
        if ($request->filled('week')) {
            $query->whereDate('week_start_date', '<=', $request->week)
                  ->whereDate('week_end_date', '>=', $request->week);
        }

        $plans = $query->orderByDesc('week_start_date')->orderByDesc('updated_at')
            ->paginate(20)->withQueryString();
        $classes = $this->selectableClasses($staff);

        return view('school.lesson-plans.plans.index', compact('plans', 'classes'));
    }

    public function create(): View
    {
        $staff = $this->restrictedStaff();
        $plan = new LessonPlan(['status' => 'draft']);

        return view('school.lesson-plans.plans.create', [
            'plan'      => $plan,
            'classes'   => $this->selectableClasses($staff),
            'teachers'  => $staff ? collect([$staff->load('user')]) : Staff::with('user')->orderBy('id')->get(),
            'isTeacher' => (bool) $staff,
            'methods'   => self::METHODS,
            'aids'      => self::AIDS,
            'selectedTopics' => collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $staff = $this->restrictedStaff();
        $isSubmit = $request->input('action') === 'submit';
        $validated = $this->validatePlan($request, $staff, null, $isSubmit);

        if ($error = $this->applyTeacherScope($staff, $validated)) {
            return back()->withInput()->with('error', $error);
        }

        $validated['school_id'] = Auth::user()->school_id;
        $validated['academic_session_id'] = $this->resolveSessionId();
        $validated['title'] = ($validated['title'] ?? null) ?: $this->deriveTitle($validated);
        $validated['status'] = 'draft';

        // Check for an existing plan with the same composite key before inserting.
        $existing = LessonPlan::where('school_id', $validated['school_id'])
            ->where('academic_session_id', $validated['academic_session_id'])
            ->where('section_id', $validated['section_id'])
            ->where('subject_id', $validated['subject_id'])
            ->where('staff_id', $validated['staff_id'])
            ->whereDate('week_start_date', $validated['week_start_date'])
            ->first();

        if ($existing) {
            return back()->withInput()->with(
                'error',
                'A lesson plan already exists for this section, subject, teacher and period. '
                . 'Please edit the existing plan instead.'
            );
        }

        try {
            $plan = DB::transaction(function () use ($validated, $request) {
                $plan = LessonPlan::create($this->planAttributes($validated));
                $this->syncTopics($plan, $request);
                return $plan;
            });
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->with(
                'error',
                'A lesson plan already exists for this section, subject, teacher and period. '
                . 'Please edit the existing plan instead.'
            );
        }

        // "Save & submit" goes straight into the workflow.
        if ($isSubmit) {
            return $this->performSubmit($plan);
        }

        return redirect()->route('school.lesson-plans.plans.show', $plan)
            ->with('success', 'Lesson plan saved as draft.');
    }

    public function show(LessonPlan $lessonPlan): View
    {
        $this->authorizeOwnership($lessonPlan);

        $lessonPlan->load([
            'schoolClass', 'section', 'subject', 'staff.user', 'hod.user', 'approver.user',
            'topics.syllabus', 'reviews.actor.user', 'comments.reviewer.user',
        ]);

        return view('school.lesson-plans.plans.show', [
            'plan'     => $lessonPlan,
            'methods'  => self::METHODS,
            'aids'     => self::AIDS,
            'editable' => $this->isEditable($lessonPlan),
        ]);
    }

    public function edit(LessonPlan $lessonPlan): View
    {
        $this->authorizeOwnership($lessonPlan);

        if (!$this->isEditable($lessonPlan)) {
            abort(403, 'This plan can no longer be edited because it is awaiting or has completed review.');
        }

        $staff = $this->restrictedStaff();

        return view('school.lesson-plans.plans.edit', [
            'plan'      => $lessonPlan,
            'classes'   => $this->selectableClasses($staff),
            'teachers'  => $staff ? collect([$staff->load('user')]) : Staff::with('user')->orderBy('id')->get(),
            'isTeacher' => (bool) $staff,
            'methods'   => self::METHODS,
            'aids'      => self::AIDS,
            'selectedTopics' => $lessonPlan->topics()->whereNotNull('syllabus_id')->pluck('syllabus_id'),
        ]);
    }

    public function update(Request $request, LessonPlan $lessonPlan): RedirectResponse
    {
        $this->authorizeOwnership($lessonPlan);

        if (!$this->isEditable($lessonPlan)) {
            return back()->with('error', 'This plan can no longer be edited.');
        }

        $staff = $this->restrictedStaff();
        $isSubmit = $request->input('action') === 'submit';
        $validated = $this->validatePlan($request, $staff, $lessonPlan->id, $isSubmit);

        if ($error = $this->applyTeacherScope($staff, $validated)) {
            return back()->withInput()->with('error', $error);
        }

        $validated['title'] = ($validated['title'] ?? null) ?: $this->deriveTitle($validated);

        try {
            DB::transaction(function () use ($lessonPlan, $validated, $request) {
                $lessonPlan->update($this->planAttributes($validated));
                $this->syncTopics($lessonPlan, $request);
            });
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->with(
                'error',
                'Another lesson plan already exists for this section, subject, teacher and period.'
            );
        }

        if ($isSubmit) {
            return $this->performSubmit($lessonPlan);
        }

        return redirect()->route('school.lesson-plans.plans.show', $lessonPlan)
            ->with('success', 'Lesson plan updated.');
    }

    public function destroy(LessonPlan $lessonPlan): RedirectResponse
    {
        $this->authorizeOwnership($lessonPlan);

        if (!$this->isEditable($lessonPlan)) {
            return back()->with('error', 'A plan under or past review cannot be deleted.');
        }

        $lessonPlan->delete();

        return redirect()->route('school.lesson-plans.plans.index')
            ->with('success', 'Lesson plan deleted.');
    }

    // ---- Workflow entry (Phase 1: submit only; HOD/principal review is Phase 2) ----

    /**
     * Submit a draft/rejected plan into the approval chain (route-bound).
     * The transition, routing, audit row and next-actor notification all
     * live in the workflow service (single source of truth).
     */
    public function submit(Request $request, LessonPlan $lessonPlan, LessonPlanWorkflow $workflow): RedirectResponse
    {
        $this->authorizeOwnership($lessonPlan);

        try {
            $workflow->submit($lessonPlan, $this->restrictedStaff());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $where = $lessonPlan->fresh()->status === 'pending_hod' ? 'your department head' : 'the principal';

        return redirect()->route('school.lesson-plans.plans.show', $lessonPlan)
            ->with('success', "Plan submitted for review by {$where}.");
    }

    /**
     * Internal submit — resolves LessonPlanWorkflow from the container so
     * store()/update() can call this directly without route-based DI.
     */
    private function performSubmit(LessonPlan $plan): RedirectResponse
    {
        $workflow = app(LessonPlanWorkflow::class);

        try {
            $workflow->submit($plan, $this->restrictedStaff());
        } catch (\RuntimeException $e) {
            return redirect()->route('school.lesson-plans.plans.show', $plan)
                ->with('error', $e->getMessage());
        }

        $where = $plan->fresh()->status === 'pending_hod' ? 'your department head' : 'the principal';

        return redirect()->route('school.lesson-plans.plans.show', $plan)
            ->with('success', "Plan submitted for review by {$where}.");
    }

    /**
     * Clone a plan into the following week (idempotent against the unique week key).
     * Topics are copied; coverage/approval state is reset to a fresh draft.
     */
    public function clone(LessonPlan $lessonPlan): RedirectResponse
    {
        $this->authorizeOwnership($lessonPlan);

        $newStart = $lessonPlan->week_start_date->copy()->addWeek();
        $newEnd   = $lessonPlan->week_end_date->copy()->addWeek();

        $exists = LessonPlan::where('staff_id', $lessonPlan->staff_id)
            ->where('section_id', $lessonPlan->section_id)
            ->where('subject_id', $lessonPlan->subject_id)
            ->whereDate('week_start_date', $newStart)
            ->first();

        if ($exists) {
            return redirect()->route('school.lesson-plans.plans.edit', $exists)
                ->with('error', 'A plan for that section/subject already exists next week — opened it for editing.');
        }

        $sessionId = $this->resolveSessionId();

        $clone = DB::transaction(function () use ($lessonPlan, $newStart, $newEnd, $sessionId) {
            $clone = $lessonPlan->replicate([
                'status', 'revision_count', 'submitted_at', 'hod_id', 'hod_action_at',
                'approved_by', 'approved_at',
            ]);
            $clone->week_start_date = $newStart;
            $clone->week_end_date = $newEnd;
            $clone->status = 'draft';
            $clone->academic_session_id = $sessionId;
            $clone->save();

            foreach ($lessonPlan->topics as $topic) {
                $clone->topics()->create([
                    'school_id'   => $clone->school_id,
                    'syllabus_id' => $topic->syllabus_id,
                    'topic_text'  => $topic->topic_text,
                    'sort_order'  => $topic->sort_order,
                ]);
            }
            return $clone;
        });

        return redirect()->route('school.lesson-plans.plans.edit', $clone)
            ->with('success', 'Plan cloned to the next week as a draft — review and submit.');
    }

    // ---- AJAX helpers --------------------------------------------------------

    /** Subjects mapped to a class (for the subject picker). */
    public function subjects(Request $request): JsonResponse
    {
        $classId = (int) $request->query('class_id');
        $subjects = Subject::whereHas('schoolClasses', fn ($q) => $q->where('school_class_id', $classId))
            ->orderBy('name')->get(['id', 'name']);

        return response()->json($subjects);
    }

    /** Syllabus chapters + topics for a class+subject, indented for a flat picker. */
    public function topics(Request $request): JsonResponse
    {
        $classId = (int) $request->query('class_id');
        $subjectId = (int) $request->query('subject_id');

        $chapters = Syllabus::where('school_class_id', $classId)
            ->where('subject_id', $subjectId)
            ->whereNull('parent_id')
            ->with(['children' => fn ($q) => $q->orderBy('order')])
            ->orderBy('order')
            ->get();

        $out = [];
        foreach ($chapters as $chapter) {
            $out[] = ['id' => $chapter->id, 'title' => $chapter->title];
            foreach ($chapter->children as $child) {
                $out[] = ['id' => $child->id, 'title' => '— ' . $child->title];
            }
        }

        return response()->json($out);
    }

    /** Suggested period count from the timetable for this section+subject (+teacher). */
    public function periods(Request $request): JsonResponse
    {
        $staff = $this->restrictedStaff();
        $sessionId = $this->resolveSessionId();

        $count = Timetable::where('section_id', (int) $request->query('section_id'))
            ->where('subject_id', (int) $request->query('subject_id'))
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->when($staff, fn ($q) => $q->where('staff_id', $staff->id))
            ->count();

        return response()->json(['periods' => $count]);
    }

    // ---- internals -----------------------------------------------------------

    private function validatePlan(Request $request, ?Staff $staff, ?int $ignoreId = null, bool $isSubmit = false): array
    {
        $schoolId = Auth::user()->school_id;
        $sessionId = $this->resolveSessionId();

        // Build a unique rule across the FULL composite key (matches the
        // lesson_plans_week_unique DB index): a plan is unique per
        // school × session × section × subject × teacher × week_start_date.
        // Without the section/subject/staff scoping this would wrongly reject the
        // second plan any teacher creates for a given week (only one plan per
        // school per week would ever be allowed). Teachers don't post staff_id —
        // it is forced to self in applyTeacherScope — so resolve it here too.
        $staffId = $staff ? $staff->id : $request->input('staff_id');

        $uniqueWeekRule = Rule::unique('lesson_plans')
            ->where('school_id', $schoolId)
            ->where('academic_session_id', $sessionId)
            ->where('section_id', $request->input('section_id'))
            ->where('subject_id', $request->input('subject_id'))
            ->where('staff_id', $staffId);
        if ($ignoreId) {
            $uniqueWeekRule->ignore($ignoreId);
        }

        $rules = [
            'school_class_id'     => ['required', Rule::exists('school_classes', 'id')->where('school_id', $schoolId)],
            'section_id'          => ['required', Rule::exists('sections', 'id')->where('school_id', $schoolId)],
            'subject_id'          => ['required', Rule::exists('subjects', 'id')->where('school_id', $schoolId)],
            'week_start_date'     => [
                'required',
                'date',
                $uniqueWeekRule,
            ],
            'week_end_date'       => [
                'required', 'date', 'after_or_equal:week_start_date',
                // A plan can cover up to ~3 months (90 days) for schools that
                // plan monthly or quarterly; reject anything beyond that.
                function ($attr, $value, $fail) use ($request) {
                    $start = $request->input('week_start_date');
                    if (!$start) {
                        return;
                    }
                    try {
                        if (\Illuminate\Support\Carbon::parse($start)->diffInDays(\Illuminate\Support\Carbon::parse($value)) > 90) {
                            $fail('The plan period cannot exceed 90 days.');
                        }
                    } catch (\Throwable $e) {
                        // Malformed dates are caught by the 'date' rule.
                    }
                },
            ],
            'title'               => ['nullable', 'string', 'max:255'],
            'learning_objectives' => [$isSubmit ? 'required' : 'nullable', 'string'],
            'teaching_methods'    => ['nullable', 'array'],
            'teaching_methods.*'  => [Rule::in(array_keys(self::METHODS))],
            'teaching_aids'       => ['nullable', 'array'],
            'teaching_aids.*'     => [Rule::in(array_keys(self::AIDS))],
            'homework_planned'    => ['nullable', 'string'],
            'planned_periods'     => ['nullable', 'integer', 'min:0', 'max:200'],
            'syllabus_ids'        => [$isSubmit ? 'required_without:adhoc_topics' : 'nullable', 'array'],
            'syllabus_ids.*'      => [Rule::exists('syllabuses', 'id')->where('school_id', $schoolId)],
            'adhoc_topics'        => [$isSubmit ? 'required_without:syllabus_ids' : 'nullable', 'string'],
            'resources_required'  => ['nullable', 'string', 'max:2000'],
            'chapter_names'       => ['nullable', 'string', 'max:2000'],
        ];

        if (!$staff) {
            $rules['staff_id'] = ['required', Rule::exists('staff', 'id')->where('school_id', $schoolId)];
        }

        $messages = [
            'week_start_date.unique' => 'A lesson plan already exists for this section, subject, teacher and period. Please edit the existing plan instead.',
            'learning_objectives.required' => 'Learning objectives are required when submitting for review.',
            'syllabus_ids.required_without' => 'Add at least one syllabus topic or additional topic before submitting.',
            'adhoc_topics.required_without' => 'Add at least one syllabus topic or additional topic before submitting.',
        ];

        return $request->validate($rules, $messages);
    }

    /** Force staff_id to self for teachers and verify the class/section is within allotment. */
    private function applyTeacherScope(?Staff $staff, array &$validated): ?string
    {
        if (!$staff) {
            return null;
        }

        $validated['staff_id'] = $staff->id;

        $allowedClass = $staff->getAllottedClassIds()->contains((int) $validated['school_class_id']);
        $allowedSection = $staff->getAllottedSectionIds()->contains((int) $validated['section_id']);

        if (!$allowedClass || !$allowedSection) {
            return 'You can only plan for classes and sections assigned to you.';
        }

        return null;
    }

    /** Pull only the lesson_plans columns out of the validated payload. */
    private function planAttributes(array $validated): array
    {
        return collect($validated)->only([
            'school_id', 'academic_session_id', 'staff_id', 'school_class_id', 'section_id',
            'subject_id', 'week_start_date', 'week_end_date', 'title', 'learning_objectives',
            'teaching_methods', 'teaching_aids', 'homework_planned', 'planned_periods', 'status',
            'resources_required', 'chapter_names',
        ])->toArray();
    }

    /**
     * Reconcile the plan's topic rows against the selected syllabus nodes + ad-hoc
     * lines. Editing is normally pre-approval, but admins may edit any plan (and a
     * school can enable post-submit edits), so this must NOT wipe coverage: rows
     * that survive the edit keep their coverage_status / covered_on / linked
     * Classwork. Only genuinely-removed topics are deleted, and removing a topic
     * that already fed the logbook also clears its linked Classwork row.
     */
    private function syncTopics(LessonPlan $plan, Request $request): void
    {
        $schoolId = $plan->school_id;

        // Index existing rows so we can carry coverage across an edit.
        $existing = $plan->topics()->get();
        $bySyllabus = $existing->whereNotNull('syllabus_id')->keyBy('syllabus_id');
        $byText = $existing->whereNull('syllabus_id')
            ->keyBy(fn ($t) => mb_strtolower(trim((string) $t->topic_text)));

        $order = 0;
        $keptIds = [];

        $upsert = function (?LessonPlanTopic $match, array $attrs) use ($plan, $schoolId, &$keptIds) {
            if ($match) {
                $match->update($attrs); // preserves coverage_status, covered_on, classwork_id
                $keptIds[] = $match->id;
                return;
            }
            $created = $plan->topics()->create($attrs + ['school_id' => $schoolId]);
            $keptIds[] = $created->id;
        };

        foreach ((array) $request->input('syllabus_ids', []) as $sid) {
            $syllabus = Syllabus::find($sid); // BelongsToSchool auto-scopes
            if (!$syllabus) {
                continue;
            }
            $upsert($bySyllabus->get($syllabus->id), [
                'syllabus_id' => $syllabus->id,
                'topic_text'  => $syllabus->title,
                'sort_order'  => $order++,
            ]);
        }

        foreach (preg_split('/\r\n|\r|\n/', (string) $request->input('adhoc_topics')) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $upsert($byText->get(mb_strtolower($line)), [
                'syllabus_id' => null,
                'topic_text'  => $line,
                'sort_order'  => $order++,
            ]);
        }

        // Delete topics that are no longer present; unlink their logbook entry first.
        foreach ($existing as $topic) {
            if (in_array($topic->id, $keptIds, true)) {
                continue;
            }
            if ($topic->classwork_id) {
                \App\Models\Classwork::where('id', $topic->classwork_id)->delete();
            }
            $topic->delete();
        }
    }

    private function deriveTitle(array $validated): string
    {
        $subject = optional(Subject::find($validated['subject_id']))->name ?? 'Lesson';
        $class = optional(SchoolClass::find($validated['school_class_id']))->name ?? '';
        $week = \Illuminate\Support\Carbon::parse($validated['week_start_date'])->format('d M Y');

        return trim("{$subject} — {$class} (week of {$week})");
    }
}

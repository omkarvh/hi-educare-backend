<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Api\V1\Staff\Concerns\ScopesOnlineExams;
use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\OnlineExam;
use App\Models\OnlineExamSchedule;
use App\Models\OnlineExamSection;
use App\Models\QuestionBank;
use App\Models\QuestionTopic;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Services\OnlineExam\DifficultyRegistry;
use App\Services\OnlineExam\ExamAssemblyService;
use App\Services\OnlineExam\ExamBuilderService;
use App\Services\OnlineExam\ExamGradingService;
use App\Services\OnlineExam\QuestionTypeRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Authoring a paper from the staff app — the mobile half of the 5-step builder.
 *
 * Every write goes through ExamBuilderService, the same one the web builder
 * uses. That is deliberate and load-bearing: a paper built on a phone must be
 * the same paper as one built in a browser, down to what blocks a publish and
 * who gets notified when it goes live. The controllers differ only in how they
 * take a request and what they hand back.
 */
class OnlineExamBuilderController extends Controller
{
    use ScopesOnlineExams;

    public function __construct(
        private readonly ExamBuilderService $builder,
        private readonly ExamAssemblyService $assembly,
        private readonly ExamGradingService $grading,
        private readonly QuestionTypeRegistry $types,
        private readonly DifficultyRegistry $difficulty,
    ) {
    }

    /** Everything the authoring forms need to describe themselves. */
    public function options(Request $request): JsonResponse
    {
        $this->ensureOnlineExamModule($request);

        $classIds = $this->scopedClassIds($request);
        $schoolId = $request->user()->school_id;

        $classes = SchoolClass::query()
            ->when($classIds !== null, fn ($q) => $q->whereIn('id', $classIds))
            ->orderedByLevel()
            ->get(['id', 'name']);

        return response()->json([
            'data' => [
                'classes'   => $classes,
                // Classes were scoped but sections were not, so a section
                // in-charge of "Nursery A" was still offered "Nursery B".
                'sections'  => Section::whereIn('school_class_id', $classes->pluck('id'))
                    ->when(
                        $classIds !== null && $request->user()?->staff,
                        fn ($q) => $q->whereIn('id', $request->user()->staff->getRelatedSectionIds())
                    )
                    ->orderBy('name')
                    ->get(['id', 'name', 'school_class_id']),
                'subjects'  => Subject::orderBy('name')->get(['id', 'name']),
                // `parent.parent` — fullName() only walks loaded ancestors, and
                // the app shows this label with no tree around it to disambiguate.
                'topics'    => QuestionTopic::with('parent.parent')->orderBy('name')->get()
                    ->map(fn (QuestionTopic $t) => ['id' => $t->id, 'name' => $t->fullName()]),
                'types'     => collect($this->types->assignableOptions())
                    ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])
                    ->values(),
                'bands'     => collect($this->difficulty->options($schoolId))
                    ->map(fn ($label, $key) => ['key' => $key, 'label' => $label])
                    ->values(),
            ],
        ]);
    }

    /**
     * Scaffold a draft — the staff app's Quick Setup.
     *
     * Mirrors the web quickStore, including the legacy NOT-NULL columns
     * (`passing_marks`, `start_time`, `end_time`) that have no DB default. Any
     * OnlineExam::create that forgets one 500s, which is exactly how the web
     * version shipped broken once.
     */
    public function store(Request $request): JsonResponse
    {
        $this->ensureOnlineExamModule($request);

        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'type'             => 'required|in:exam,quiz,practice',
            'school_class_id'  => 'required|exists:school_classes,id',
            'section_id'       => 'required|exists:sections,id',
            'subject_id'       => 'required|exists:subjects,id',
            'duration_minutes' => 'required|integer|min:1',
            'start_time'       => 'required|date',
            'end_time'         => 'required|date|after:start_time',
        ]);

        $classIds = $this->scopedClassIds($request);

        if ($classIds !== null && !in_array((int) $validated['school_class_id'], $classIds, true)) {
            abort(403, 'You can only create papers for the classes you teach.');
        }

        $exam = DB::transaction(function () use ($validated, $request) {
            $exam = OnlineExam::create($validated + [
                // Set explicitly rather than leaning on BelongsToSchool's
                // creating hook, which fills it from auth(). That holds for a
                // normal request and fails loudly for anything else — a queued
                // job, a console call — and the failure is a 500 on insert.
                'school_id'           => $request->user()->school_id,
                'total_marks'         => 0,
                'passing_marks'       => 0,
                'publish_state'       => 'draft',
                'academic_session_id' => AcademicSession::where('school_id', $request->user()->school_id)
                    ->where('is_current', true)
                    ->value('id'),
                'created_by'          => $request->user()->id,
            ]);

            $exam->sections()->create([
                'school_id' => $exam->school_id,
                'name'      => 'Section 1',
                'position'  => 1,
            ]);

            $schedule = $exam->schedules()->create([
                'school_id'        => $exam->school_id,
                'title'            => 'Main schedule',
                'starts_at'        => $validated['start_time'],
                'ends_at'          => $validated['end_time'],
                'duration_minutes' => $validated['duration_minutes'],
                'is_active'        => true,
            ]);

            $this->builder->syncTargets(
                $schedule,
                [$validated['school_class_id'] . ':' . $validated['section_id']]
            );

            return $exam;
        });

        return response()->json([
            'data'    => ['exam_id' => $exam->id],
            'message' => 'Draft created. Add questions and schedules, then publish.',
        ], 201);
    }

    /** The whole paper, as the builder screens need it. */
    public function show(Request $request, OnlineExam $exam): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $exam);

        $exam->load(['sections.examQuestions.question', 'schedules.targets']);
        $rows = $this->grading->paperRows($exam);

        return response()->json([
            'data' => [
                'id'            => $exam->id,
                'title'         => $exam->title,
                'type'          => $exam->type,
                'publish_state' => $exam->publish_state ?? 'published',
                'subject_id'    => $exam->subject_id,
                'duration_minutes'  => $exam->duration_minutes,
                'passing_marks'     => $exam->passing_marks,
                'pass_percentage'   => $exam->pass_percentage,
                'instructions_html' => $exam->instructions_html,
                // The raw bag, not the ExamSettings reader: the settings form
                // edits what was stored, and the reader's defaults would make
                // an unsaved default look like a deliberate choice.
                'settings'      => $exam->settings ?? [],
                'total_marks'   => $this->assembly->totalMarks($exam, $rows),
                'balance'       => collect($this->assembly->balanceOf($rows, $exam->school_id))
                    ->map(fn ($band, $key) => $band + ['key' => $key])
                    ->values(),
                // The same advisory the web builder shows: questions this cohort
                // has already drilled with the solution visible.
                'exposure'      => $exam->isPractice() ? null : $this->assembly->practiceExposureOf($rows),
                'publish_blocker' => $this->builder->publishBlocker($exam),
                'sections'      => $exam->sections->map(fn (OnlineExamSection $section) => [
                    'id'                   => $section->id,
                    'name'                 => $section->name,
                    'position'             => $section->position,
                    'instructions_html'    => $section->instructions_html,
                    'duration_minutes'     => $section->duration_minutes,
                    'marks_per_question'   => $section->marks_per_question,
                    'negative_marks'       => $section->negative_marks,
                    'cutoff_percentage'    => $section->cutoff_percentage,
                    'is_optional'          => (bool) $section->is_optional,
                    'pick_count'           => $section->pick_count,
                    'difficulty_blueprint' => $section->difficulty_blueprint,
                    'shortfall'            => array_values(array_filter(
                        $this->assembly->shortfallFor($section, $section->examQuestions),
                        fn ($r) => $r['short'] > 0
                    )),
                    'questions'            => $section->examQuestions->map(fn ($row) => [
                        'row_id'      => $row->id,
                        'question_id' => $row->question_bank_id,
                        'question'    => Str::limit(strip_tags((string) $row->question?->question), 120),
                        'type'        => $row->question ? $this->types->for($row->question)->label() : '—',
                        'difficulty'  => $this->difficulty->label($row->question?->difficulty, $exam->school_id),
                        'marks'       => $row->effectiveMarks($row->question),
                        'position'    => $row->position,
                    ])->values(),
                ])->values(),
                'schedules'     => $exam->schedules->map(fn (OnlineExamSchedule $schedule) => [
                    'id'               => $schedule->id,
                    'title'            => $schedule->title,
                    'starts_at'        => $schedule->starts_at,
                    'ends_at'          => $schedule->ends_at,
                    'duration_minutes' => $schedule->duration_minutes,
                    'max_attempts'     => $schedule->max_attempts,
                    'is_active'        => (bool) $schedule->is_active,
                    'state'            => $schedule->windowState(),
                    'has_attempts'     => !$this->builder->canDeleteSchedule($schedule),
                    // The "classId" / "classId:sectionId" shape syncTargets takes
                    // back, so the app round-trips what it was given.
                    'targets'          => $schedule->targets->map(
                        fn ($t) => $t->school_class_id . ($t->section_id ? ':' . $t->section_id : '')
                    )->values(),
                ])->values(),
            ],
        ]);
    }

    // ── step 1 & 2: details and settings ─────────────────────────────────────

    public function updateDetails(Request $request, OnlineExam $exam): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $exam);

        $validated = $request->validate([
            'title'             => 'required|string|max:255',
            'type'              => 'required|in:exam,quiz,practice',
            'subject_id'        => 'required|exists:subjects,id',
            'duration_minutes'  => 'required|integer|min:1',
            'passing_marks'     => 'nullable|integer|min:0',
            'pass_percentage'   => 'nullable|numeric|min:0|max:100',
            'instructions_html' => 'nullable|string',
        ]);

        $exam->update($validated);

        return response()->json(['message' => 'Details saved.']);
    }

    public function updateSettings(Request $request, OnlineExam $exam): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $exam);

        $validated = $request->validate([
            'marks_mode'             => 'required|in:auto,manual',
            'base_marks'             => 'nullable|numeric|min:0',
            'negative_marking'       => 'nullable|boolean',
            'negative_ratio'         => 'nullable|numeric|min:0|max:1',
            'partial_credit'         => 'nullable|boolean',
            'shuffle_questions'      => 'nullable|boolean',
            'shuffle_options'        => 'nullable|boolean',
            'section_navigation'     => 'required|in:free,locked',
            'section_cutoff_enabled' => 'nullable|boolean',
            'restrict_attempts'      => 'nullable|boolean',
            'max_attempts'           => 'nullable|integer|min:1',
            'hide_solutions'         => 'nullable|boolean',
            'show_leaderboard'       => 'nullable|boolean',
            'show_result_mode'       => 'required|in:immediate,after_close,manual,scheduled',
            'result_release_at'      => 'nullable|required_if:show_result_mode,scheduled|date',
            'allow_review'           => 'nullable|boolean',
            'show_difficulty'        => 'nullable|boolean',
            'disable_finish_button'  => 'nullable|boolean',
            'question_list_view'     => 'nullable|boolean',
        ]);

        // The app sends real JSON booleans, so unlike the web form there are no
        // absent-means-false checkboxes to normalise — but a missing key must
        // still land as false rather than inheriting the old value.
        foreach ([
            'negative_marking', 'partial_credit', 'shuffle_questions', 'shuffle_options',
            'section_cutoff_enabled', 'restrict_attempts', 'hide_solutions',
            'show_leaderboard', 'allow_review', 'show_difficulty',
            'disable_finish_button', 'question_list_view',
        ] as $flag) {
            $validated[$flag] = $request->boolean($flag);
        }

        if ($validated['show_result_mode'] !== 'scheduled') {
            unset($validated['result_release_at']);
        }

        // Preserve the operational manual-release flag across a settings save.
        $existing = is_array($exam->settings) ? $exam->settings : [];
        if (array_key_exists('results_released', $existing)) {
            $validated['results_released'] = $existing['results_released'];
        }

        $exam->update(['settings' => $validated]);
        $this->builder->refreshTotalMarks($exam);

        return response()->json(['message' => 'Settings saved.']);
    }

    // ── step 3: sections ─────────────────────────────────────────────────────

    public function storeSection(Request $request, OnlineExam $exam): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $exam);

        $section = $exam->sections()->create($this->validateSection($request) + [
            'school_id' => $exam->school_id,
            'position'  => (int) $exam->sections()->max('position') + 1,
        ]);

        return response()->json([
            'data'    => ['section_id' => $section->id],
            'message' => 'Section added.',
        ], 201);
    }

    public function updateSection(Request $request, OnlineExam $exam, OnlineExamSection $section): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $exam);
        $this->assertBelongs($exam, $section->online_exam_id);

        $section->update($this->validateSection($request));
        $this->builder->refreshTotalMarks($exam);

        return response()->json(['message' => 'Section updated.']);
    }

    public function destroySection(Request $request, OnlineExam $exam, OnlineExamSection $section): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $exam);
        $this->assertBelongs($exam, $section->online_exam_id);

        $fallback = $this->builder->deleteSection($exam, $section);

        if (!$fallback) {
            return response()->json(['message' => 'A paper must keep at least one section.'], 422);
        }

        return response()->json([
            'message' => 'Section removed; its questions moved to ' . $fallback->name . '.',
        ]);
    }

    // ── step 4: questions ────────────────────────────────────────────────────

    /** The bank, minus what is already on this paper. */
    public function questionPool(Request $request, OnlineExam $exam): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $exam);

        $already = $exam->examQuestions()->pluck('question_bank_id');

        $questions = QuestionBank::assignable()
            ->whereNotIn('id', $already)
            ->when($request->filled('search'), fn ($q) => $q->where('question', 'like', '%' . $request->string('search') . '%'))
            ->when($request->filled('school_class_id'), fn ($q) => $q->where('school_class_id', $request->integer('school_class_id')))
            ->when($request->filled('subject_id'), fn ($q) => $q->where('subject_id', $request->integer('subject_id')))
            ->when($request->filled('question_type'), fn ($q) => $q->where('question_type', $request->string('question_type')))
            ->when($request->filled('difficulty'), fn ($q) => $q->where('difficulty', $request->string('difficulty')))
            // Sub-tree, not a literal id — picking a chapter must find the
            // questions filed under its topics and sub-topics, or the picker
            // comes back empty and reads as an empty bank.
            ->when($request->filled('question_topic_id'), fn ($q) => $q->whereIn(
                'question_topic_id',
                QuestionTopic::expandIds([$request->integer('question_topic_id')])
            ))
            ->limit(100)
            ->get(['id', 'question', 'question_type', 'difficulty', 'marks']);

        return response()->json([
            'data' => $questions->map(fn (QuestionBank $q) => [
                'id'         => $q->id,
                'question'   => Str::limit(strip_tags($q->question), 120),
                'type'       => $this->types->has($q->question_type)
                    ? $this->types->get($q->question_type)->label()
                    : $q->question_type,
                'difficulty' => $this->difficulty->label($q->difficulty, $exam->school_id),
                'marks'      => (float) $q->marks,
            ])->values(),
        ]);
    }

    public function attachQuestions(Request $request, OnlineExam $exam): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $exam);

        $validated = $request->validate([
            'online_exam_section_id' => 'required|integer',
            'questions'              => 'required|array|min:1',
            'questions.*'            => 'integer',
        ]);

        $section = $exam->sections()->findOrFail($validated['online_exam_section_id']);
        $added = $this->builder->attachQuestions($exam, $section, $validated['questions']);

        return response()->json([
            'data'    => ['added' => $added],
            'message' => $added === 0
                // firstOrCreate makes a re-add a no-op; say so rather than
                // claiming a success that changed nothing.
                ? 'Those questions were already on this paper.'
                : $added . ' ' . Str::plural('question', $added) . ' added.',
        ]);
    }

    public function detachQuestion(Request $request, OnlineExam $exam, int $examQuestionId): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $exam);

        $row = $exam->examQuestions()->findOrFail($examQuestionId);

        QuestionBank::whereKey($row->question_bank_id)->where('usage_count', '>', 0)->decrement('usage_count');
        $row->delete();

        $this->builder->refreshTotalMarks($exam);

        return response()->json(['message' => 'Question removed.']);
    }

    // ── step 5: schedules ────────────────────────────────────────────────────

    public function storeSchedule(Request $request, OnlineExam $exam): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $exam);

        $validated = $this->validateSchedule($request);
        $targets = $validated['targets'];
        unset($validated['targets']);

        DB::transaction(function () use ($exam, $validated, $targets) {
            $schedule = $exam->schedules()->create($validated + ['school_id' => $exam->school_id]);
            $this->builder->syncTargets($schedule, $targets);
        });

        return response()->json(['message' => 'Schedule added.'], 201);
    }

    public function updateSchedule(Request $request, OnlineExam $exam, OnlineExamSchedule $schedule): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $exam);
        $this->assertBelongs($exam, $schedule->online_exam_id);

        $validated = $this->validateSchedule($request);
        $targets = $validated['targets'];
        unset($validated['targets']);

        DB::transaction(function () use ($schedule, $validated, $targets) {
            $schedule->update($validated);
            $schedule->targets()->delete();
            $this->builder->syncTargets($schedule, $targets);
        });

        return response()->json(['message' => 'Schedule updated.']);
    }

    public function destroySchedule(Request $request, OnlineExam $exam, OnlineExamSchedule $schedule): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $exam);
        $this->assertBelongs($exam, $schedule->online_exam_id);

        if (!$this->builder->canDeleteSchedule($schedule)) {
            return response()->json([
                'message' => 'Students have already sat this schedule — deactivate it instead of deleting it.',
            ], 422);
        }

        $schedule->delete();

        return response()->json(['message' => 'Schedule removed.']);
    }

    // ── publish ──────────────────────────────────────────────────────────────

    public function publish(Request $request, OnlineExam $exam): JsonResponse
    {
        $this->ensureOnlineExamModule($request);
        $this->guardExam($request, $exam);

        $target = $request->input('state') === 'draft' ? 'draft' : 'published';

        if ($target === 'published' && $blocker = $this->builder->publishBlocker($exam)) {
            return response()->json(['message' => $blocker], 422);
        }

        // Notifications fire inside the service, once, on the transition — so a
        // paper published from a phone reaches the same parents as one
        // published from the browser.
        $this->builder->setPublishState($exam, $target);

        return response()->json([
            'data'    => ['publish_state' => $target],
            'message' => $target === 'published'
                ? 'Paper published — students can now see it.'
                : 'Paper moved back to draft.',
        ]);
    }

    // ── internals ────────────────────────────────────────────────────────────

    /** @return array<string, mixed> */
    private function validateSection(Request $request): array
    {
        $validated = $request->validate([
            'name'               => 'required|string|max:120',
            'instructions_html'  => 'nullable|string',
            'duration_minutes'   => 'nullable|integer|min:1',
            'marks_per_question' => 'nullable|numeric|min:0',
            'negative_marks'     => 'nullable|numeric|min:0',
            'cutoff_percentage'  => 'nullable|numeric|min:0|max:100',
            'is_optional'        => 'nullable|boolean',
            'pick_count'         => 'nullable|integer|min:1',
            'blueprint'          => 'nullable|array',
            'blueprint.*'        => 'nullable|integer|min:0',
        ]);

        $blueprint = $this->builder->normaliseBlueprint((array) ($validated['blueprint'] ?? []));

        unset($validated['blueprint']);

        $validated['is_optional'] = $request->boolean('is_optional');
        $validated['difficulty_blueprint'] = $blueprint;

        return $validated;
    }

    /** @return array<string, mixed> */
    private function validateSchedule(Request $request): array
    {
        $validated = $request->validate([
            'title'            => 'nullable|string|max:120',
            'starts_at'        => 'required|date',
            'ends_at'          => 'required|date|after:starts_at',
            'duration_minutes' => 'nullable|integer|min:1',
            'max_attempts'     => 'nullable|integer|min:1',
            'access_code'      => 'nullable|string|max:32',
            'is_active'        => 'nullable|boolean',
            'targets'          => 'required|array|min:1',
            'targets.*'        => 'string',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        return $validated;
    }

    private function assertBelongs(OnlineExam $exam, ?int $ownerId): void
    {
        abort_unless((int) $ownerId === (int) $exam->id, 404);
    }
}

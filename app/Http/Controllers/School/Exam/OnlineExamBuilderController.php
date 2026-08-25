<?php

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Models\OnlineExam;
use App\Models\OnlineExamSchedule;
use App\Models\OnlineExamSection;
use App\Models\QuestionBank;
use App\Models\QuestionTopic;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Notifications\OnlineExamPublishedNotification;
use App\Models\AcademicSession;
use App\Models\Student;
use App\Services\OnlineExam\DifficultyRegistry;
use App\Services\OnlineExam\ExamAssemblyService;
use App\Services\OnlineExam\ExamBuilderService;
use App\Services\OnlineExam\ExamGradingService;
use App\Services\OnlineExam\QuestionTypeRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * The 5-step exam builder: Details → Settings → Sections → Questions →
 * Schedules.
 *
 * Split out from OnlineExamController, which owns the list, the one-shot create
 * and the results. This one owns everything about editing a paper's structure —
 * a concern that did not exist before P2, because a paper WAS a flat list of
 * questions with no structure to edit.
 */
class OnlineExamBuilderController extends Controller
{
    public function __construct(
        private readonly QuestionTypeRegistry $types,
        private readonly DifficultyRegistry $difficulty,
        private readonly ExamAssemblyService $assembly,
        private readonly ExamGradingService $grading,
        // The write rules moved to ExamBuilderService when the staff app gained
        // authoring: a paper built on a phone must be the same paper as one
        // built here, and that only holds if both go through one definition.
        private readonly ExamBuilderService $builder,
    ) {
    }

    /**
     * The builder page. All five steps render as tabs on one screen rather than
     * a wizard the author must walk end-to-end — editing a paper's schedule
     * should not mean stepping past its questions.
     */
    public function edit(Request $request, OnlineExam $exam)
    {
        Gate::authorize('update', $exam);

        $exam->load(['sections.examQuestions.question', 'schedules.targets', 'subject', 'schoolClass']);

        $rows = $this->grading->paperRows($exam);

        return view('school.exams.online_exam.builder', [
            'exam'         => $exam,
            'step'         => $request->query('step', 'details'),
            'classes'      => SchoolClass::orderedByLevel()->get(),
            'subjects'     => Subject::orderBy('name')->get(),
            // Lets the Subject picker follow the Class picker (see _questions).
            'subjectClassMap' => Subject::classMembershipMap(),
            'sections'     => Section::orderBy('name')->get(),
            // `parent.parent` — fullName() only walks loaded ancestors, and a
            // sub-topic shown without its chapter is ambiguous in a blueprint.
            'topics'       => QuestionTopic::with('parent.parent')->orderBy('name')->get(),
            'typeOptions'  => $this->types->options(),
            'bandOptions'  => $this->difficulty->options($exam->school_id),
            'balance'      => $this->assembly->balanceOf($rows, $exam->school_id),
            // Advisory: questions this cohort has already drilled in practice,
            // where they were shown the solution. Only meaningful on a paper
            // that counts, so practice sets do not ask.
            'exposure'     => $exam->isPractice()
                ? null
                : $this->assembly->practiceExposureOf($rows),
            'totalMarks'   => $this->assembly->totalMarks($exam, $rows),
            'shortfalls'   => $this->shortfalls($exam),
            'questionCount' => $rows->count(),
        ]);
    }

    /**
     * Blueprint shortfalls per section — "Algebra asks for 5 Hard but only 3
     * are tagged". Surfacing this in the builder is the entire reason anyone
     * maintains a difficulty tag, and it has to appear BEFORE a student sits
     * the paper rather than as a support ticket afterwards.
     *
     * @return array<int, array<string, mixed>>
     */
    private function shortfalls(OnlineExam $exam): array
    {
        $out = [];

        foreach ($exam->sections as $section) {
            $pool = $section->examQuestions;
            $report = $this->assembly->shortfallFor($section, $pool);

            $short = array_filter($report, fn ($r) => $r['short'] > 0);

            if ($short !== []) {
                $out[$section->id] = ['section' => $section->name, 'bands' => $short];
            }
        }

        return $out;
    }

    // ── step 1: details ─────────────────────────────────────────────────────

    public function updateDetails(Request $request, OnlineExam $exam): RedirectResponse
    {
        Gate::authorize('update', $exam);

        $validated = $request->validate([
            'title'             => 'required|string|max:255',
            'type'              => 'required|in:exam,quiz,practice',
            'school_class_id'   => 'required|exists:school_classes,id',
            'section_id'        => 'required|exists:sections,id',
            'subject_id'        => 'required|exists:subjects,id',
            'duration_minutes'  => 'required|integer|min:1',
            'passing_marks'     => 'nullable|integer|min:0',
            'pass_percentage'   => 'nullable|numeric|min:0|max:100',
            'instructions_html' => 'nullable|string',
        ]);

        // The section must live in the chosen class — otherwise the paper targets
        // a section outside its own class and scheduling/rosters break.
        $sectionInClass = Section::where('id', $validated['section_id'])
            ->where('school_class_id', $validated['school_class_id'])
            ->exists();

        if (! $sectionInClass) {
            return back()->withInput()->withErrors([
                'section_id' => 'Choose a ' . term('section', false, true) . ' that belongs to the selected ' . term('class', false, true) . '.',
            ]);
        }

        $exam->update($validated);

        return $this->back($exam, 'details', 'Details saved.');
    }

    // ── step 2: settings ────────────────────────────────────────────────────

    public function updateSettings(Request $request, OnlineExam $exam): RedirectResponse
    {
        Gate::authorize('update', $exam);

        $validated = $request->validate([
            'marks_mode'            => 'required|in:auto,manual',
            'base_marks'            => 'nullable|numeric|min:0',
            'negative_marking'      => 'nullable|boolean',
            'negative_ratio'        => 'nullable|numeric|min:0|max:1',
            'partial_credit'        => 'nullable|boolean',
            'shuffle_questions'     => 'nullable|boolean',
            'shuffle_options'       => 'nullable|boolean',
            'section_navigation'    => 'required|in:free,locked',
            'section_cutoff_enabled' => 'nullable|boolean',
            'restrict_attempts'     => 'nullable|boolean',
            'max_attempts'          => 'nullable|integer|min:1',
            'hide_solutions'        => 'nullable|boolean',
            'show_leaderboard'      => 'nullable|boolean',
            'show_result_mode'      => 'required|in:immediate,after_close,manual,scheduled',
            'result_release_at'     => 'nullable|required_if:show_result_mode,scheduled|date',
            'allow_review'          => 'nullable|boolean',
            'show_difficulty'       => 'nullable|boolean',
            'disable_finish_button' => 'nullable|boolean',
            'question_list_view'    => 'nullable|boolean',
        ]);

        // Checkboxes only post when ticked, so absent means false — merging over
        // the existing bag would leave un-ticked boxes stuck on.
        foreach ([
            'negative_marking', 'partial_credit', 'shuffle_questions', 'shuffle_options',
            'section_cutoff_enabled', 'restrict_attempts', 'hide_solutions',
            'show_leaderboard', 'allow_review', 'show_difficulty',
            'disable_finish_button', 'question_list_view',
        ] as $flag) {
            $validated[$flag] = $request->boolean($flag);
        }

        // Drop a stale release timestamp when the mode is no longer scheduled.
        if ($validated['show_result_mode'] !== 'scheduled') {
            unset($validated['result_release_at']);
        }

        // `results_released` is operational (set by the "Publish results" button,
        // not this form). Saving settings must not silently un-publish results.
        $existing = is_array($exam->settings) ? $exam->settings : [];
        if (array_key_exists('results_released', $existing)) {
            $validated['results_released'] = $existing['results_released'];
        }

        $exam->update(['settings' => $validated]);

        // Auto marks change what every question is worth, so the stored total
        // has to be recomputed or the list page starts lying.
        $this->refreshTotalMarks($exam);

        return $this->back($exam, 'settings', 'Settings saved.');
    }

    // ── step 3: sections ────────────────────────────────────────────────────

    public function storeSection(Request $request, OnlineExam $exam): RedirectResponse
    {
        Gate::authorize('update', $exam);

        $validated = $this->validateSection($request);

        $exam->sections()->create($validated + [
            'school_id' => $exam->school_id,
            'position'  => (int) $exam->sections()->max('position') + 1,
        ]);

        return $this->back($exam, 'sections', 'Section added.');
    }

    public function updateSection(Request $request, OnlineExam $exam, OnlineExamSection $section): RedirectResponse
    {
        Gate::authorize('update', $exam);
        $this->assertBelongs($exam, $section->online_exam_id);

        $section->update($this->validateSection($request));

        $this->refreshTotalMarks($exam);

        return $this->back($exam, 'sections', 'Section updated.');
    }

    public function destroySection(OnlineExam $exam, OnlineExamSection $section): RedirectResponse
    {
        Gate::authorize('update', $exam);
        $this->assertBelongs($exam, $section->online_exam_id);

        $fallback = $this->builder->deleteSection($exam, $section);

        if (!$fallback) {
            return $this->back($exam, 'sections', 'A paper must keep at least one section.', true);
        }

        return $this->back($exam, 'sections', 'Section removed; its questions moved to ' . $fallback->name . '.');
    }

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

    // ── step 4: questions ───────────────────────────────────────────────────

    /** Attach questions to a section. */
    public function attachQuestions(Request $request, OnlineExam $exam): RedirectResponse
    {
        Gate::authorize('update', $exam);

        $validated = $request->validate([
            'online_exam_section_id' => 'required|exists:online_exam_sections,id',
            'questions'              => 'required|array|min:1',
            'questions.*'            => 'integer',
        ]);

        $section = $exam->sections()->findOrFail($validated['online_exam_section_id']);

        $this->builder->attachQuestions($exam, $section, $validated['questions']);

        return $this->back($exam, 'questions', 'Questions added.');
    }

    public function detachQuestion(OnlineExam $exam, int $examQuestionId): RedirectResponse
    {
        Gate::authorize('update', $exam);

        $row = $exam->examQuestions()->findOrFail($examQuestionId);

        DB::transaction(function () use ($row) {
            QuestionBank::whereKey($row->question_bank_id)
                ->where('usage_count', '>', 0)
                ->decrement('usage_count');

            $row->delete();
        });

        $this->refreshTotalMarks($exam);

        return $this->back($exam, 'questions', 'Question removed from this paper.');
    }

    /** Per-paper marks override, and moving a question between sections. */
    public function updateQuestionRow(Request $request, OnlineExam $exam, int $examQuestionId): RedirectResponse
    {
        Gate::authorize('update', $exam);

        $validated = $request->validate([
            'marks'                  => 'nullable|numeric|min:0',
            'negative_marks'         => 'nullable|numeric|min:0',
            'position'               => 'nullable|integer|min:0',
            'online_exam_section_id' => 'nullable|exists:online_exam_sections,id',
        ]);

        $exam->examQuestions()->findOrFail($examQuestionId)->update($validated);

        $this->refreshTotalMarks($exam);

        return $this->back($exam, 'questions', 'Question updated.');
    }

    /** Candidate questions for the picker, filtered the same way the bank is. */
    public function questionPool(Request $request, OnlineExam $exam)
    {
        Gate::authorize('update', $exam);

        $questions = $this->builder->candidatePool($exam, $this->poolFilters($request), 200);

        return response()->json($questions->map(fn ($q) => [
            'id'         => $q->id,
            'question'   => \Illuminate\Support\Str::limit(strip_tags($q->question), 90),
            'type'       => $this->types->has($q->question_type) ? $this->types->get($q->question_type)->label() : $q->question_type,
            'difficulty' => $this->difficulty->label($q->difficulty, $exam->school_id),
            'marks'      => (float) $q->marks,
        ]));
    }

    /**
     * Auto-fill a section from the bank.
     *
     * The parameter-driven paper the client asked for: pick a subject / topic /
     * type / difficulty and let the module pull the questions, instead of ticking
     * them one by one. Honours the section's difficulty blueprint when it has one
     * (per-band counts), else takes a flat `count`. APPENDS — see clearSection.
     */
    public function autoFillSection(Request $request, OnlineExam $exam): RedirectResponse
    {
        Gate::authorize('update', $exam);

        $validated = $request->validate([
            'online_exam_section_id' => 'required|exists:online_exam_sections,id',
            'count'                  => 'nullable|integer|min:1|max:200',
        ]);

        $section = $exam->sections()->findOrFail($validated['online_exam_section_id']);

        $usesBlueprint = !empty($section->difficulty_blueprint);

        // No blueprint AND no count = nothing to do; tell the author how to drive it.
        if (!$usesBlueprint && empty($validated['count'])) {
            return $this->back($exam, 'questions',
                'Set how many questions to pull, or give this section a difficulty blueprint on the Sections tab.', true);
        }

        $result = $this->builder->autoFill(
            $exam,
            $section,
            $this->poolFilters($request),
            $validated['count'] ?? null
        );

        if ($result['picked'] === 0) {
            return $this->back($exam, 'questions',
                'No unused questions in the bank match those filters — nothing was added.', true);
        }

        $message = "Auto-filled {$result['added']} " . Str::plural('question', $result['added']) . " into {$section->name}.";

        if ($result['short'] > 0) {
            $message .= " {$result['short']} short of the {$result['requested']} requested — the bank did not have enough matching questions.";
        }

        return $this->back($exam, 'questions', $message);
    }

    /** Empty a section without deleting it (the undo for a bad auto-fill). */
    public function clearSection(OnlineExam $exam, OnlineExamSection $section): RedirectResponse
    {
        Gate::authorize('update', $exam);
        $this->assertBelongs($exam, $section->online_exam_id);

        $removed = $this->builder->clearSection($exam, $section);

        return $this->back($exam, 'questions',
            $removed === 0 ? 'That section was already empty.' : "Removed {$removed} " . Str::plural('question', $removed) . " from {$section->name}.");
    }

    /**
     * The shared filter shape read off a builder request — used by both the
     * manual picker and auto-fill so they can never disagree on the field names.
     *
     * @return array<string, mixed>
     */
    private function poolFilters(Request $request): array
    {
        return array_filter([
            'school_class_id'   => $request->input('school_class_id'),
            'subject_id'        => $request->input('subject_id'),
            'question_type'     => $request->input('question_type'),
            'difficulty'        => $request->input('difficulty'),
            'question_topic_id' => $request->input('question_topic_id'),
        ], fn ($v) => $v !== null && $v !== '');
    }

    // ── step 5: schedules ───────────────────────────────────────────────────

    public function storeSchedule(Request $request, OnlineExam $exam): RedirectResponse
    {
        Gate::authorize('update', $exam);

        $validated = $this->validateSchedule($request);
        $targets = $validated['targets'];
        unset($validated['targets']);

        DB::transaction(function () use ($exam, $validated, $targets) {
            $schedule = $exam->schedules()->create($validated + ['school_id' => $exam->school_id]);
            $this->syncTargets($schedule, $targets);
        });

        return $this->back($exam, 'schedules', 'Schedule added.');
    }

    public function updateSchedule(Request $request, OnlineExam $exam, OnlineExamSchedule $schedule): RedirectResponse
    {
        Gate::authorize('update', $exam);
        $this->assertBelongs($exam, $schedule->online_exam_id);

        $validated = $this->validateSchedule($request);
        $targets = $validated['targets'];
        unset($validated['targets']);

        DB::transaction(function () use ($schedule, $validated, $targets) {
            $schedule->update($validated);
            $schedule->targets()->delete();
            $this->syncTargets($schedule, $targets);
        });

        return $this->back($exam, 'schedules', 'Schedule updated.');
    }

    public function destroySchedule(OnlineExam $exam, OnlineExamSchedule $schedule): RedirectResponse
    {
        Gate::authorize('update', $exam);
        $this->assertBelongs($exam, $schedule->online_exam_id);

        if (!$this->builder->canDeleteSchedule($schedule)) {
            return $this->back(
                $exam,
                'schedules',
                'Students have already sat this schedule — deactivate it instead of deleting it.',
                true
            );
        }

        $schedule->delete();

        return $this->back($exam, 'schedules', 'Schedule removed.');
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

    /**
     * Targets arrive as "classId" or "classId:sectionId" — a bare class id
     * means the whole class, which stays correct when a new section is added
     * to that class later.
     *
     * @param array<int, string> $targets
     */
    private function syncTargets(OnlineExamSchedule $schedule, array $targets): void
    {
        $this->builder->syncTargets($schedule, $targets);
    }

    // ── publish ─────────────────────────────────────────────────────────────

    /**
     * Publish or unpublish.
     *
     * Papers are created as DRAFTS now. Before P2 creating an exam notified
     * every parent in the class immediately, so there was no way to prepare a
     * paper quietly — you built it in public and hoped nobody looked. The
     * notification fires here instead, once, on the transition to published.
     */
    public function publish(Request $request, OnlineExam $exam): RedirectResponse
    {
        Gate::authorize('update', $exam);

        $target = $request->input('state') === 'draft' ? 'draft' : 'published';

        if ($target === 'published' && $blocker = $this->builder->publishBlocker($exam)) {
            return $this->back(
                $exam,
                str_contains($blocker, 'question') ? 'questions' : 'schedules',
                $blocker,
                true
            );
        }

        $this->builder->setPublishState($exam, $target);

        return $this->back(
            $exam,
            'details',
            $target === 'published' ? 'Paper published — students can now see it.' : 'Paper moved back to draft.'
        );
    }


    // ── helpers ─────────────────────────────────────────────────────────────

    /** Keep `online_exams.total_marks` in step with what the assembler computes. */
    private function refreshTotalMarks(OnlineExam $exam): void
    {
        $this->builder->refreshTotalMarks($exam);
    }

    private function assertBelongs(OnlineExam $exam, ?int $ownerId): void
    {
        abort_unless((int) $ownerId === (int) $exam->id, 404);
    }

    private function back(OnlineExam $exam, string $step, string $message, bool $isError = false): RedirectResponse
    {
        return redirect()
            ->route('school.online-exam.builder.edit', ['exam' => $exam->id, 'step' => $step])
            ->with($isError ? 'error' : 'success', $message);
    }
}

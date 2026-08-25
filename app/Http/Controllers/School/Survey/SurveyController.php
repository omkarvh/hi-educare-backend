<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Survey;

use App\Enums\Survey\AudienceType;
use App\Enums\Survey\QuestionType;
use App\Enums\Survey\SurveyKind;
use App\Enums\Survey\SurveyStatus;
use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Survey\Survey;
use App\Services\Survey\SurveyCycle;
use App\Support\AcademicContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/**
 * Admin-side builder for the Feedback & Surveys module (P0).
 *
 * Row-level access is enforced by SurveyPolicy; per-capability access is gated by
 * route permission middleware. Questions and targets are synced from the
 * full-screen builder as arrays inside store()/update() within a transaction.
 */
class SurveyController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Survey::class);

        $showAll = $request->query('session') === 'all';

        $surveys = Survey::query()
            ->withCount(['questions', 'invitations', 'responses'])
            ->when(!$showAll, fn ($q) => $q->forSession(AcademicContext::effectiveId()))
            ->when($request->filled('kind'), fn ($q) => $q->where('kind', $request->kind))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%' . $request->q . '%'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('school.survey.index', [
            'surveys'  => $surveys,
            'kinds'    => SurveyKind::options(),
            'statuses' => SurveyStatus::options(),
            'showAll'  => $showAll,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Survey::class);

        $survey = new Survey([
            'kind'          => $request->query('kind', SurveyKind::Survey->value),
            'audience_type' => AudienceType::Internal->value,
            'status'        => SurveyStatus::Draft->value,
        ]);

        return view('school.survey.builder', $this->builderData($survey));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Survey::class);

        $data = $this->validateSurvey($request);

        $survey = DB::transaction(function () use ($data, $request) {
            $anonymous = $data['is_anonymous'] ?? false;

            $survey = Survey::create([
                'academic_session_id' => AcademicContext::effectiveId(),
                'created_by'          => $request->user()->id,
                'kind'                => $data['kind'],
                'title'               => $data['title'],
                'description'         => $data['description'] ?? null,
                'is_anonymous'        => $anonymous,
                'audience_type'       => $data['audience_type'],
                'closes_at'           => $data['closes_at'] ?? null,
                // Anonymous surveys can't dedupe a resubmit (no respondent link), so resubmit is forced off.
                'allow_resubmit'      => $anonymous ? false : ($data['allow_resubmit'] ?? false),
                'force_popup'         => $data['force_popup'] ?? false,
                'recurrence'          => !empty($data['recurrence_freq']) ? ['freq' => $data['recurrence_freq']] : null,
                'settings'            => ['one_per_device' => (bool) ($data['one_per_device'] ?? true)],
                'status'              => SurveyStatus::Draft->value,
            ]);

            $this->syncQuestions($survey, $data['questions']);
            $this->syncTargets($survey, $request);
            $survey->ensurePublicToken();

            return $survey;
        });

        return redirect()
            ->route('school.survey.edit', $survey)
            ->with('success', 'Survey saved as a draft. Review the audience, then publish.');
    }

    public function edit(Request $request, Survey $survey): View
    {
        Gate::authorize('update', $survey);

        $survey->load('questions', 'targets');

        return view('school.survey.builder', $this->builderData($survey));
    }

    public function update(Request $request, Survey $survey): RedirectResponse
    {
        Gate::authorize('update', $survey);

        $data = $this->validateSurvey($request, $survey);

        DB::transaction(function () use ($survey, $data, $request) {
            // Anonymity is locked once responses exist.
            $anonymous = $survey->isLocked() ? $survey->is_anonymous : ($data['is_anonymous'] ?? false);

            $survey->update([
                'kind'           => $data['kind'],
                'title'          => $data['title'],
                'description'    => $data['description'] ?? null,
                'is_anonymous'   => $anonymous,
                'audience_type'  => $data['audience_type'],
                'closes_at'      => $data['closes_at'] ?? null,
                // Anonymous surveys can't dedupe a resubmit (no respondent link), so resubmit is forced off.
                'allow_resubmit' => $anonymous ? false : ($data['allow_resubmit'] ?? false),
                'force_popup'    => $data['force_popup'] ?? false,
                'recurrence'     => $this->resolveRecurrence($survey, $data['recurrence_freq'] ?? null),
                'settings'       => array_merge((array) $survey->settings, ['one_per_device' => (bool) ($data['one_per_device'] ?? true)]),
            ]);

            $this->syncQuestions($survey, $data['questions']);
            $this->syncTargets($survey, $request);
            $survey->ensurePublicToken();
        });

        return redirect()
            ->route('school.survey.edit', $survey)
            ->with('success', 'Survey updated.');
    }

    public function show(Survey $survey): View
    {
        Gate::authorize('view', $survey);

        $survey->load('questions')->loadCount(['invitations', 'responses']);

        return view('school.survey.show', compact('survey'));
    }

    public function publish(Request $request, Survey $survey, \App\Services\Survey\SurveyPublisher $publisher): RedirectResponse
    {
        Gate::authorize('publish', $survey);

        if ($survey->answerableQuestions()->isEmpty()) {
            return back()->with('error', 'Add at least one question before publishing.');
        }
        // A public/mixed survey is reachable via its link, so internal targets are
        // optional there; an internal-only survey still needs an audience.
        if ($survey->targets()->count() === 0 && !$survey->hasPublicChannel()) {
            return back()->with('error', 'Choose at least one audience before publishing.');
        }

        $survey->ensurePublicToken();
        $created = $publisher->publish($survey);

        return redirect()
            ->route('school.survey.show', $survey)
            ->with('success', "Survey published. {$created} recipient(s) invited.");
    }

    public function close(Survey $survey): RedirectResponse
    {
        Gate::authorize('close', $survey);

        $survey->update(['status' => SurveyStatus::Closed->value]);

        return back()->with('success', 'Survey closed. It is no longer accepting responses.');
    }

    public function destroy(Survey $survey): RedirectResponse
    {
        Gate::authorize('delete', $survey);

        if ($survey->responses()->exists()) {
            return back()->with('error', 'This survey already has responses and cannot be deleted. Close it instead.');
        }

        $survey->delete();

        return redirect()
            ->route('school.survey.index')
            ->with('success', 'Survey deleted.');
    }

    // ── internals ─────────────────────────────────────────────────────────────

    /** @return array<string, mixed> */
    private function validateSurvey(Request $request, ?Survey $survey = null): array
    {
        return $request->validate([
            'kind'              => ['required', Rule::in(array_keys(SurveyKind::options()))],
            'title'             => ['required', 'string', 'max:255'],
            'description'       => ['nullable', 'string', 'max:2000'],
            'is_anonymous'      => ['sometimes', 'boolean'],
            'allow_resubmit'    => ['sometimes', 'boolean'],
            'force_popup'       => ['sometimes', 'boolean'],
            'closes_at'         => ['nullable', 'date'],

            'questions'                 => ['required', 'array', 'min:1'],
            'questions.*.type'          => ['required', Rule::in(array_keys(QuestionType::options()))],
            'questions.*.prompt'        => ['required', 'string', 'max:1000'],
            'questions.*.help_text'     => ['nullable', 'string', 'max:1000'],
            'questions.*.is_required'   => ['sometimes', 'boolean'],
            'questions.*.choices'       => ['nullable', 'array'],
            'questions.*.choices.*'     => ['nullable', 'string', 'max:255'],
            'questions.*.scale_min'     => ['nullable', 'integer', 'min:0', 'max:10'],
            'questions.*.scale_max'     => ['nullable', 'integer', 'min:1', 'max:10'],

            'target_role_ids'    => ['nullable', 'array'],
            'target_role_ids.*'  => ['integer'],
            'target_class_ids'   => ['nullable', 'array'],
            'target_class_ids.*' => ['integer'],
            'class_audience'     => ['nullable', Rule::in(['students', 'parents'])],

            'recurrence_freq'    => ['nullable', Rule::in(array_keys(SurveyCycle::FREQUENCIES))],
            'audience_type'      => ['required', Rule::in(array_keys(AudienceType::options()))],
            'one_per_device'     => ['sometimes', 'boolean'],
        ]);
    }

    /**
     * Preserve an existing recurrence schedule when the frequency is unchanged;
     * reset it when the frequency changes; clear it when turned off.
     *
     * @return array<string, mixed>|null
     */
    private function resolveRecurrence(Survey $survey, ?string $freq): ?array
    {
        if (empty($freq)) {
            return null;
        }

        $existing = (array) $survey->recurrence;
        if (($existing['freq'] ?? null) === $freq) {
            return $existing; // keep next_run_at / last_cycle
        }

        return ['freq' => $freq]; // frequency changed → re-arm on next publish
    }

    /** @param array<int, array<string, mixed>> $questions */
    private function syncQuestions(Survey $survey, array $questions): void
    {
        $survey->questions()->delete();

        foreach (array_values($questions) as $order => $q) {
            $type = QuestionType::from($q['type']);
            $options = null;

            if ($type->needsOptions()) {
                $choices = collect($q['choices'] ?? [])
                    ->filter(fn ($c) => filled($c))
                    ->map(fn ($label) => ['id' => (string) Str::uuid(), 'label' => $label])
                    ->values()
                    ->all();
                $options = ['choices' => $choices];
            } elseif ($type === QuestionType::Rating) {
                $options = [
                    'min' => (int) ($q['scale_min'] ?? 1),
                    'max' => (int) ($q['scale_max'] ?? 5),
                ];
            }

            $survey->questions()->create([
                'order'       => $order,
                'type'        => $type->value,
                'prompt'      => $q['prompt'],
                'help_text'   => $q['help_text'] ?? null,
                'is_required' => (bool) ($q['is_required'] ?? false),
                'options'     => $options,
            ]);
        }
    }

    private function syncTargets(Survey $survey, Request $request): void
    {
        $survey->targets()->delete();

        foreach ($request->input('target_role_ids', []) as $roleId) {
            $survey->targets()->create([
                'targetable_type' => Role::class,
                'targetable_id'   => (int) $roleId,
            ]);
        }
        // Class targets carry an audience: 'students' (their own logins) or
        // 'parents' (the guardians' logins). Defaults to students.
        $classAudience = $request->input('class_audience') === 'parents' ? 'parents' : 'students';
        foreach ($request->input('target_class_ids', []) as $classId) {
            $survey->targets()->create([
                'targetable_type' => SchoolClass::class,
                'targetable_id'   => (int) $classId,
                'audience'        => $classAudience,
            ]);
        }
    }

    /** @return array<string, mixed> */
    private function builderData(Survey $survey): array
    {
        return [
            'survey'        => $survey,
            'kinds'         => SurveyKind::options(),
            'frequencies'   => SurveyCycle::FREQUENCIES,
            'audiences'     => AudienceType::options(),
            'questionTypes' => QuestionType::options(),
            'roles'         => Role::whereNotIn('name', ['superadmin', 'super-admin'])->orderBy('name')->get(['id', 'name']),
            'classes'       => SchoolClass::orderedByLevel()->get(['id', 'name']),
            'selectedRoleIds'  => $survey->exists
                ? $survey->targets->where('targetable_type', Role::class)->pluck('targetable_id')->all()
                : [],
            'selectedClassIds' => $survey->exists
                ? $survey->targets->where('targetable_type', SchoolClass::class)->pluck('targetable_id')->all()
                : [],
            'selectedClassAudience' => $survey->exists
                ? ($survey->targets->firstWhere('targetable_type', SchoolClass::class)->audience ?? 'students')
                : 'students',
        ];
    }
}

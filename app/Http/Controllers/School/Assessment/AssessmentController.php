<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Assessment;

use App\Enums\Assessment\AssessmentType;
use App\Enums\Assessment\ConductedVia;
use App\Enums\Assessment\Frequency;
use App\Enums\Assessment\OccurrenceStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Assessment;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use App\Support\AcademicContext;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AssessmentController extends Controller
{
    use AuthorizesRequests;
    use \App\Http\Controllers\School\Assessment\Concerns\ScopesAssessmentAudience;

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Assessment::class);

        $showAll = $request->query('session') === 'all';

        $query = Assessment::with(['subject', 'schoolClass', 'section'])
            ->when(!$showAll, fn ($q) => $q->forSession(AcademicContext::effectiveId()))
            ->withCount('occurrences')
            ->latest();

        // Teachers see only their own assessments; admins/coordinators see all.
        $user = $request->user();
        if (!$user->can('assessment.marks.publish')) {
            $query->where('created_by', optional($user->staff)->id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }
        if ($request->filled('class_id')) {
            $query->where('school_class_id', $request->class_id);
        }
        if ($request->filled('from')) {
            $query->whereHas('occurrences', fn ($q) => $q->whereDate('scheduled_date', '>=', $request->from));
        }
        if ($request->filled('to')) {
            $query->whereHas('occurrences', fn ($q) => $q->whereDate('scheduled_date', '<=', $request->to));
        }

        $assessments = $query->paginate(20)->withQueryString();
        $classes = $this->classesForUser($user);
        // Browse filter: "All classes" is valid, so show all subjects then; narrow
        // to the class's subjects only once a specific class is chosen.
        $subjects = $request->integer('class_id')
            ? $this->subjectsForClass($user, (int) $request->integer('class_id'))
            : $this->subjectsForUser($user);

        return view('school.assessment.assessments.index', [
            'assessments' => $assessments,
            'classes'     => $classes,
            'subjects'    => $subjects,
            'types'       => AssessmentType::options(),
            'showAll'     => $showAll,
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Assessment::class);

        $assessment = new Assessment([
            'type'      => AssessmentType::Quiz->value,
            'frequency' => Frequency::Once->value,
        ]);

        return view('school.assessment.assessments.create', $this->formData($request, $assessment));
    }

    /**
     * AJAX: subjects + sections for a class, scoped to what the current user may
     * use. Drives the Class → Subject / Section cascade on the form.
     */
    public function options(Request $request): JsonResponse
    {
        $this->authorize('create', Assessment::class);

        $classId = (int) $request->input('class_id') ?: null;

        return response()->json([
            'subjects' => $this->subjectsForClass($request->user(), $classId)
                ->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
            'sections' => $this->sectionsForClass($request->user(), $classId)
                ->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Assessment::class);

        $validated = $this->validateAssessment($request);
        $scheduledDate = $validated['scheduled_date'];
        unset($validated['scheduled_date']);

        $validated['academic_session_id'] = $this->resolveSessionId();
        $validated['created_by'] = optional($request->user()->staff)->id;

        $assessment = Assessment::create($validated);

        // Auto-create the first concrete sitting. Recurrence (next sitting on
        // publish) is wired in P2.
        $assessment->occurrences()->create([
            'scheduled_date' => $scheduledDate,
            'status'         => OccurrenceStatus::Scheduled->value,
        ]);

        return redirect()
            ->route('school.assessment.assessments.show', $assessment)
            ->with('success', 'Assessment created. Open the sitting to enter marks.');
    }

    public function show(Assessment $assessment): View
    {
        $this->authorize('view', $assessment);

        $assessment->load(['subject', 'schoolClass', 'section', 'creator.user']);
        $occurrences = $assessment->occurrences()
            ->withCount(['results as entered_count' => fn ($q) => $q->whereNotNull('marks_obtained')])
            ->orderByDesc('scheduled_date')
            ->get();

        return view('school.assessment.assessments.show', compact('assessment', 'occurrences'));
    }

    public function edit(Request $request, Assessment $assessment): View
    {
        $this->authorize('update', $assessment);

        return view('school.assessment.assessments.edit', $this->formData($request, $assessment));
    }

    public function update(Request $request, Assessment $assessment): RedirectResponse
    {
        $this->authorize('update', $assessment);

        $validated = $this->validateAssessment($request, isUpdate: true, existing: $assessment);
        unset($validated['scheduled_date']); // the sitting date is not edited here

        // Once marks exist, the audience can't be re-pointed from under them.
        if ($this->hasAnyMarks($assessment)) {
            $audienceChanged = (int) $validated['subject_id'] !== (int) $assessment->subject_id
                || (int) $validated['school_class_id'] !== (int) $assessment->school_class_id
                || (int) ($validated['section_id'] ?? 0) !== (int) ($assessment->section_id ?? 0);

            if ($audienceChanged) {
                return back()->withInput()->withErrors([
                    'subject_id' => 'Marks have already been entered — subject, class and section are locked. Create a new assessment to change the audience.',
                ]);
            }
        }

        $assessment->update($validated);

        return redirect()
            ->route('school.assessment.assessments.show', $assessment)
            ->with('success', 'Assessment updated.');
    }

    public function destroy(Assessment $assessment): RedirectResponse
    {
        $this->authorize('delete', $assessment);

        if ($this->hasAnyMarks($assessment)) {
            return back()->with('error', 'This assessment already has marks and cannot be deleted.');
        }

        $assessment->occurrences()->delete();
        $assessment->delete();

        return redirect()
            ->route('school.assessment.assessments.index')
            ->with('success', 'Assessment deleted.');
    }

    // ----------------------------------------------------------------------

    private function validateAssessment(Request $request, bool $isUpdate = false, ?Assessment $existing = null): array
    {
        $rules = [
            'title'           => ['required', 'string', 'max:255'],
            'type'            => ['required', Rule::in(array_keys(AssessmentType::options()))],
            'subject_id'      => ['required', $this->schoolScopedExists('subjects')],
            'school_class_id' => ['required', $this->schoolScopedExists('school_classes')],
            'section_id'      => ['nullable', $this->schoolScopedExists('sections')],
            'total_marks'     => ['required', 'numeric', 'min:1', 'max:9999'],
            'passing_marks'   => ['nullable', 'numeric', 'min:0', 'lte:total_marks'],
            'frequency'       => ['required', Rule::in(array_keys(Frequency::options()))],
            'conducted_via'   => ['nullable', Rule::in(array_keys(ConductedVia::options()))],
            'instructions'    => ['nullable', 'string'],
        ];

        if (!$isUpdate) {
            $rules['scheduled_date'] = ['required', 'date'];
        }

        $validated = $request->validate($rules);

        $this->enforceAudienceScope($request->user(), $validated, $existing);

        return $validated;
    }

    /**
     * Beyond "belongs to my school", the chosen subject must belong to the chosen
     * class (class_subject), and a scoped teacher may only target classes,
     * subjects and sections they are actually assigned to teach.
     *
     * @param array<string, mixed> $validated
     */
    private function enforceAudienceScope(User $user, array $validated, ?Assessment $existing = null): void
    {
        $classId   = (int) $validated['school_class_id'];
        $subjectId = (int) $validated['subject_id'];
        $sectionId = (int) ($validated['section_id'] ?? 0);
        $scoped    = $this->scopedToOwnClasses($user);

        // An unchanged audience on an existing row is always allowed — editing a
        // title shouldn't trip over a class_subject mapping added later.
        $unchanged = fn (string $field, int $value): bool => $existing !== null
            && (int) ($existing->{$field} ?? 0) === $value;

        $errors = [];

        if (!$unchanged('school_class_id', $classId)
            && !$this->classesForUser($user)->contains('id', $classId)) {
            $errors['school_class_id'] = 'You can only create assessments for your assigned classes.';
        }

        if (!$unchanged('subject_id', $subjectId)
            && !$this->subjectsForClass($user, $classId)->contains('id', $subjectId)) {
            $errors['subject_id'] = $scoped
                ? 'Pick a subject that belongs to the selected class and that you teach.'
                : 'Pick a subject that belongs to the selected class.';
        }

        if ($sectionId && !$unchanged('section_id', $sectionId)
            && !$this->sectionsForClass($user, $classId)->contains('id', $sectionId)) {
            $errors['section_id'] = $scoped
                ? 'Pick a section you are assigned to, or leave it as whole class.'
                : 'That section does not belong to the selected class.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function schoolScopedExists(string $table)
    {
        return Rule::exists($table, 'id')->where('school_id', auth()->user()->school_id);
    }

    private function hasAnyMarks(Assessment $assessment): bool
    {
        return $assessment->occurrences()
            ->whereHas('results', fn ($q) => $q->whereNotNull('marks_obtained'))
            ->exists();
    }

    private function resolveSessionId(): ?int
    {
        return AcademicContext::getSessionId()
            ?? optional(AcademicSession::where('is_current', true)->first())->id;
    }

    /** @return array<string, mixed> */
    private function formData(Request $request, Assessment $assessment): array
    {
        $user = $request->user();
        $currentClassId = (int) old('school_class_id', $assessment->school_class_id) ?: null;

        $subjects = $this->subjectsForClass($user, $currentClassId);
        $sections = $this->sectionsForClass($user, $currentClassId);

        // For an existing row, make sure its saved subject/section stay selectable
        // even if a class_subject mapping was added (or scope changed) afterwards.
        if ($assessment->exists) {
            if ($assessment->subject_id && !$subjects->contains('id', $assessment->subject_id)) {
                $subjects = $subjects->push(Subject::find($assessment->subject_id))->filter()->values();
            }
            if ($assessment->section_id && !$sections->contains('id', $assessment->section_id)) {
                $sections = $sections->push(Section::find($assessment->section_id))->filter()->values();
            }
        }

        return [
            'assessment'     => $assessment,
            'classes'        => $this->classesForUser($user),
            // Subject & Section are cascaded off the class. Pre-fill them for the
            // currently selected class so edit/validation-bounce keeps its options.
            'subjects'       => $subjects,
            'sections'       => $sections,
            'types'          => AssessmentType::options(),
            'frequencies'    => Frequency::options(),
            'conductedVia'   => ConductedVia::options(),
        ];
    }
}

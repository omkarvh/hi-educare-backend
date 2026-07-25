<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Enums\Assessment\AssessmentType;
use App\Enums\Assessment\ConductedVia;
use App\Enums\Assessment\Frequency;
use App\Enums\Assessment\OccurrenceStatus;
use App\Http\Controllers\Api\V1\Staff\Concerns\ChecksAssessmentModule;
use App\Http\Controllers\Controller;
use App\Http\Controllers\School\Assessment\Concerns\ScopesAssessmentAudience;
use App\Models\AcademicSession;
use App\Models\Assessment;
use App\Models\AssessmentOccurrence;
use App\Models\AssessmentResult;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use App\Support\AcademicContext;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Staff app — full Continuous Assessment management, JSON mirror of the web
 * School\Assessment\AssessmentController. Row scoping, audience rules and the
 * marks-lock are identical to the web; the policies are the single source of
 * truth. Mark entry / publishing / reports live in sibling controllers.
 */
class AssessmentController extends Controller
{
    use AuthorizesRequests;
    use ChecksAssessmentModule;
    use ScopesAssessmentAudience;

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $this->ensureAssessmentModule($request);

            return $next($request);
        });
    }

    /** Landing KPIs + recent assessments (mirrors web DashboardController). */
    public function dashboard(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Assessment::class);

        $user = $request->user();
        $scopeOwn = !$user->can('assessment.marks.publish');
        $staffId = optional($user->staff)->id;

        $ownAssessment = fn ($q) => $q->when($scopeOwn, fn ($qq) => $qq->where('created_by', $staffId));
        $occBase = AssessmentOccurrence::whereHas('assessment', $ownAssessment);

        $avgPct = AssessmentResult::query()
            ->whereNotNull('marks_obtained')
            ->where('attendance_status', 'present')
            ->whereHas('occurrence.assessment', $ownAssessment)
            ->avg('percentage');

        $stats = [
            'assessments' => Assessment::query()->where($ownAssessment)->count(),
            'sittings'    => (clone $occBase)->count(),
            'published'   => (clone $occBase)->where('status', OccurrenceStatus::Published->value)->count(),
            'avg_pct'     => $avgPct !== null ? round((float) $avgPct, 1) : null,
        ];

        $recent = Assessment::query()
            ->where($ownAssessment)
            ->with(['subject:id,name', 'schoolClass:id,name', 'section:id,name'])
            ->withCount('occurrences')
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (Assessment $a) => $this->summaryRow($a));

        return response()->json([
            'data' => [
                'stats'  => $stats,
                'recent' => $recent,
                'can'    => $this->capabilities($user),
            ],
        ]);
    }

    /** Paginated list with the same browse filters as the web index. */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Assessment::class);

        $user = $request->user();

        $query = Assessment::with(['subject:id,name', 'schoolClass:id,name', 'section:id,name'])
            ->withCount('occurrences')
            ->latest();

        if (!$user->can('assessment.marks.publish')) {
            $query->where('created_by', optional($user->staff)->id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->integer('subject_id'));
        }
        if ($request->filled('class_id')) {
            $query->where('school_class_id', $request->integer('class_id'));
        }
        if ($request->filled('from')) {
            $query->whereHas('occurrences', fn ($q) => $q->whereDate('scheduled_date', '>=', $request->from));
        }
        if ($request->filled('to')) {
            $query->whereHas('occurrences', fn ($q) => $q->whereDate('scheduled_date', '<=', $request->to));
        }

        $page = $query->paginate(20)->withQueryString();

        return response()->json([
            'data' => collect($page->items())->map(fn (Assessment $a) => $this->summaryRow($a)),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page'    => $page->lastPage(),
                'total'        => $page->total(),
            ],
        ]);
    }

    /** Dropdown data for the create/edit form (types, frequencies, classes). */
    public function formOptions(Request $request): JsonResponse
    {
        $this->authorize('create', Assessment::class);

        return response()->json([
            'data' => [
                'types'          => $this->enumOptions(AssessmentType::options()),
                'frequencies'    => $this->enumOptions(Frequency::options()),
                'conducted_via'  => $this->enumOptions(ConductedVia::options()),
                'classes'        => $this->classesForUser($request->user())
                    ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values(),
            ],
        ]);
    }

    /** Class → Subject / Section cascade for the form. */
    public function options(Request $request): JsonResponse
    {
        $this->authorize('create', Assessment::class);

        $classId = (int) $request->input('class_id') ?: null;

        return response()->json([
            'data' => [
                'subjects' => $this->subjectsForClass($request->user(), $classId)
                    ->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
                'sections' => $this->sectionsForClass($request->user(), $classId)
                    ->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Assessment::class);

        $validated = $this->validateAssessment($request);
        $scheduledDate = $validated['scheduled_date'];
        unset($validated['scheduled_date']);

        $validated['academic_session_id'] = $this->resolveSessionId();
        $validated['created_by'] = optional($request->user()->staff)->id;

        $assessment = Assessment::create($validated);

        $assessment->occurrences()->create([
            'scheduled_date' => $scheduledDate,
            'status'         => OccurrenceStatus::Scheduled->value,
        ]);

        return response()->json([
            'message' => 'Assessment created. Open the sitting to enter marks.',
            'data'    => $this->detailPayload($assessment->fresh()),
        ], 201);
    }

    /** Assessment header + its sittings (entered counts), like the web show page. */
    public function show(Request $request, Assessment $assessment): JsonResponse
    {
        $this->authorize('view', $assessment);

        return response()->json(['data' => $this->detailPayload($assessment)]);
    }

    public function update(Request $request, Assessment $assessment): JsonResponse
    {
        $this->authorize('update', $assessment);

        $validated = $this->validateAssessment($request, isUpdate: true, existing: $assessment);
        unset($validated['scheduled_date']);

        if ($this->hasAnyMarks($assessment)) {
            $audienceChanged = (int) $validated['subject_id'] !== (int) $assessment->subject_id
                || (int) $validated['school_class_id'] !== (int) $assessment->school_class_id
                || (int) ($validated['section_id'] ?? 0) !== (int) ($assessment->section_id ?? 0);

            if ($audienceChanged) {
                throw ValidationException::withMessages([
                    'subject_id' => 'Marks have already been entered — subject, class and section are locked. Create a new assessment to change the audience.',
                ]);
            }
        }

        $assessment->update($validated);

        return response()->json([
            'message' => 'Assessment updated.',
            'data'    => $this->detailPayload($assessment->fresh()),
        ]);
    }

    public function destroy(Request $request, Assessment $assessment): JsonResponse
    {
        $this->authorize('delete', $assessment);

        if ($this->hasAnyMarks($assessment)) {
            return response()->json([
                'message' => 'This assessment already has marks and cannot be deleted.',
            ], 422);
        }

        $assessment->occurrences()->delete();
        $assessment->delete();

        return response()->json(['message' => 'Assessment deleted.']);
    }

    /** One sitting's full result roster (kept from the original read-only API). */
    public function occurrenceResults(Request $request, AssessmentOccurrence $occurrence): JsonResponse
    {
        $this->authorize('view', $occurrence);

        $occurrence->load(['assessment:id,title,total_marks', 'results.student:id,first_name,last_name,roll_no']);

        $rows = $occurrence->results->map(fn (AssessmentResult $r) => [
            'student'    => trim(($r->student->first_name ?? '') . ' ' . ($r->student->last_name ?? '')),
            'roll_no'    => $r->student->roll_no ?? null,
            'absent'     => $r->attendance_status === 'absent',
            'marks'      => $r->marks_obtained,
            'percentage' => $r->percentage,
        ]);

        return response()->json([
            'data' => [
                'assessment'  => $occurrence->assessment?->title,
                'date'        => optional($occurrence->scheduled_date)->format('d M, Y'),
                'status'      => $occurrence->status?->value,
                'total_marks' => $occurrence->assessment?->total_marks,
                'results'     => $rows,
            ],
        ]);
    }

    // ----------------------------------------------------------------------

    private function summaryRow(Assessment $a): array
    {
        return [
            'id'          => $a->id,
            'title'       => $a->title,
            'type'        => $a->type?->value,
            'type_label'  => $a->type?->label(),
            'subject'     => $a->subject?->name,
            'subject_id'  => $a->subject_id,
            'class'       => $a->schoolClass?->name,
            'class_id'    => $a->school_class_id,
            'section'     => $a->section?->name,
            'section_id'  => $a->section_id,
            'total_marks' => $a->total_marks,
            'frequency'   => $a->frequency?->label(),
            'sittings'    => $a->occurrences_count ?? $a->occurrences()->count(),
        ];
    }

    private function detailPayload(Assessment $assessment): array
    {
        $assessment->load(['subject:id,name', 'schoolClass:id,name', 'section:id,name', 'creator.user:id,name']);

        $occurrences = $assessment->occurrences()
            ->withCount(['results as entered_count' => fn ($q) => $q->whereNotNull('marks_obtained')])
            ->orderByDesc('scheduled_date')
            ->get()
            ->map(fn (AssessmentOccurrence $o) => [
                'id'             => $o->id,
                'scheduled_date' => optional($o->scheduled_date)->format('d M, Y'),
                'status'         => $o->status?->value,
                'status_label'   => $o->status?->label(),
                'is_locked'      => $o->isLocked(),
                'entered_count'  => $o->entered_count,
                'published_at'   => optional($o->published_at)->format('d M, Y'),
            ]);

        $user = request()->user();

        return [
            'id'            => $assessment->id,
            'title'         => $assessment->title,
            'type'          => $assessment->type?->value,
            'type_label'    => $assessment->type?->label(),
            'subject'       => $assessment->subject?->name,
            'subject_id'    => $assessment->subject_id,
            'class'         => $assessment->schoolClass?->name,
            'class_id'      => $assessment->school_class_id,
            'section'       => $assessment->section?->name,
            'section_id'    => $assessment->section_id,
            'total_marks'   => $assessment->total_marks,
            'passing_marks' => $assessment->passing_marks,
            'frequency'     => $assessment->frequency?->value,
            'conducted_via' => $assessment->conducted_via?->value,
            'instructions'  => $assessment->instructions,
            'created_by'    => optional($assessment->creator)->id,
            'creator_name'  => optional(optional($assessment->creator)->user)->name,
            'can'           => [
                'update' => $user?->can('update', $assessment) ?? false,
                'delete' => $user?->can('delete', $assessment) ?? false,
                'locked' => $this->hasAnyMarks($assessment),
            ],
            'occurrences'   => $occurrences,
        ];
    }

    /** value => label maps, returned as a list the app can render directly. */
    private function enumOptions(array $options): array
    {
        return collect($options)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values()->all();
    }

    private function capabilities(User $user): array
    {
        return [
            'manage'  => $user->can('assessment.manage'),
            'enter'   => $user->can('assessment.marks.enter'),
            'publish' => $user->can('assessment.marks.publish'),
            'report'  => $user->can('assessment.report.view'),
        ];
    }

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

    /** @param array<string, mixed> $validated */
    private function enforceAudienceScope(User $user, array $validated, ?Assessment $existing = null): void
    {
        $classId   = (int) $validated['school_class_id'];
        $subjectId = (int) $validated['subject_id'];
        $sectionId = (int) ($validated['section_id'] ?? 0);
        $scoped    = $this->scopedToOwnClasses($user);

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
}

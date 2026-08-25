<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentSession;
use App\Models\User;
use App\Services\Fees\DueFeesQuery;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Staff app — a teacher's own students with outstanding fees, for daily
 * follow-up (call / email / WhatsApp the parent). Read-only: this screen never
 * collects money.
 *
 * Scope is the spine of this controller:
 *   - `fees.due.view`      (admin / accountant) → any class, whole school.
 *   - `fees.due.view.own`  (teacher)            → hard-locked to the teacher's
 *                                                 allotted sections, no matter
 *                                                 what class_id is requested.
 */
class ClassFeesDueController extends Controller
{
    public function __construct(private DueFeesQuery $dueFees)
    {
    }

    /** Class / section options for the filter, scoped to what the user may see. */
    public function classes(Request $request): JsonResponse
    {
        $user = $request->user();
        $sessionId = AcademicSession::where('is_current', true)->value('id');

        if ($this->seesWholeSchool($user)) {
            $classes = SchoolClass::with(['sections:id,school_class_id,name'])
                ->orderedByLevel()->get();
        } else {
            $sectionIds = $this->allottedSectionIds($user);
            $classIds = Section::whereIn('id', $sectionIds)->pluck('school_class_id')->unique();
            $classes = SchoolClass::whereIn('id', $classIds)
                ->with(['sections' => fn ($q) => $q->whereIn('id', $sectionIds)])
                ->orderedByLevel()->get();
        }

        return response()->json([
            'data' => $classes->map(fn (SchoolClass $c) => [
                'id'       => $c->id,
                'name'     => $c->name,
                'sections' => $c->sections->map(fn (Section $s) => ['id' => $s->id, 'name' => $s->name])->values(),
            ])->values(),
            'filters' => [
                ['value' => 'all',           'label' => 'Full Due (All Time)'],
                ['value' => 'this_month',    'label' => 'Due This Month'],
                ['value' => 'this_quarter',  'label' => 'Due This Quarter'],
                ['value' => 'next_6_months', 'label' => 'Due Next 6 Months'],
                ['value' => 'custom',        'label' => 'Custom Demand Date'],
            ],
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'class_id'    => ['nullable', 'integer'],
            'section_id'  => ['nullable', 'integer'],
            'filter_type' => ['nullable', 'in:all,this_month,this_quarter,next_6_months,custom'],
            'due_date'    => ['nullable', 'date'],
            'search'      => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $demandDate = $this->dueFees->resolveDemandDate($request->input('filter_type', 'all'), $request->input('due_date'));
        $studentIds = $this->resolveScope($request, $user);

        $sym = $user->school->currency_symbol ?? '';

        $query = $this->dueFees->studentsQuery($demandDate, $studentIds)
            ->with(['currentSession.schoolClass:id,name', 'currentSession.section:id,name']);

        if ($request->filled('search')) {
            $term = $request->input('search');
            $query->where(function ($q) use ($term) {
                $q->where('admission_no', 'like', "%{$term}%")
                    ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$term}%"])
                    ->orWhere('father_name', 'like', "%{$term}%")
                    ->orWhere('guardian_name', 'like', "%{$term}%");
            });
        }

        $page = $query->orderByDesc('agg_due')->paginate(20);

        $rows = collect($page->items())->map(fn (Student $s) => $this->row($s, $demandDate));

        $summary = $this->dueFees->summary($demandDate, $studentIds);

        return response()->json([
            'data'    => $rows,
            'summary' => [
                'students' => $summary['students'],
                'total'    => $summary['total'],
                'paid'     => $summary['paid'],
                'discount' => $summary['discount'],
                'due'      => $summary['due'],
            ],
            'meta' => [
                'current_page'    => $page->currentPage(),
                'last_page'       => $page->lastPage(),
                'total'           => $page->total(),
                'currency_symbol' => $sym,
                'can_collect'     => $user->can('fees.collect'),
            ],
        ]);
    }

    /** Streamed PDF of the filtered list (for sharing / printing). */
    public function pdf(Request $request, DueFeesQuery $dueFees): Response
    {
        $user = $request->user();
        $demandDate = $dueFees->resolveDemandDate($request->input('filter_type', 'all'), $request->input('due_date'));
        $studentIds = $this->resolveScope($request, $user);

        $students = $dueFees->studentsQuery($demandDate, $studentIds)
            ->with(['currentSession.schoolClass:id,name', 'currentSession.section:id,name'])
            ->orderByDesc('agg_due')
            ->get()
            ->map(fn (Student $s) => $this->row($s, $demandDate));

        return Pdf::loadView('staff.fees.due_pdf', [
            'rows'        => $students,
            'summary'     => $dueFees->summary($demandDate, $studentIds),
            'school'      => $user->school,
            'sym'         => $user->school->currency_symbol ?? '',
            'filterLabel' => $this->filterLabel($request),
            'generatedAt' => Carbon::now()->format('d M Y, h:i A'),
        ])->setPaper('a4', 'portrait')->stream('class-due-fees.pdf');
    }

    // ----------------------------------------------------------------------

    private function row(Student $s, ?Carbon $demandDate): array
    {
        return [
            'id'           => $s->id,
            'admission_no' => $s->admission_no ?: 'N/A',
            'name'         => trim($s->first_name . ' ' . $s->last_name) ?: 'N/A',
            'class'        => optional(optional($s->currentSession)->schoolClass)->name,
            'section'      => optional(optional($s->currentSession)->section)->name,
            'parent_name'  => $s->parent_name ?: 'N/A',
            'groups'       => (int) ($s->agg_groups ?? 0),
            'due_date'     => $this->dueFees->formatDateRange($s->agg_min_date, $s->agg_max_date),
            'total'        => (float) ($s->agg_total ?? 0),
            'paid'         => (float) ($s->agg_paid ?? 0),
            'discount'     => (float) ($s->agg_discount ?? 0),
            'due'          => (float) ($s->agg_due ?? 0),
            'contacts'     => $this->contacts($s),
            'breakdown'    => $this->dueFees->breakdown($s, $demandDate),
        ];
    }

    /** Non-empty parent phones / emails, labelled, for the call/mail/WhatsApp actions. */
    private function contacts(Student $s): array
    {
        $phones = collect([
            ['label' => 'Father', 'number' => $s->father_phone],
            ['label' => 'Mother', 'number' => $s->mother_phone],
            ['label' => 'Guardian', 'number' => $s->guardian_phone],
        ])->filter(fn ($p) => !empty($p['number']))->values();

        $emails = collect([
            ['label' => 'Parent', 'email' => $s->parent_email],
            ['label' => 'Guardian', 'email' => $s->guardian_email],
        ])->filter(fn ($e) => !empty($e['email']))->values();

        return ['phones' => $phones, 'emails' => $emails];
    }

    /**
     * The student-id scope for this request, enforcing the permission boundary.
     * Returns null only for a whole-school admin with no class filter.
     *
     * @return array<int>|null
     */
    private function resolveScope(Request $request, User $user): ?array
    {
        $classId   = $request->integer('class_id') ?: null;
        $sectionId = $request->integer('section_id') ?: null;

        if ($this->seesWholeSchool($user)) {
            return $this->dueFees->rosterIds($classId, $sectionId);
        }

        // Teacher: clamp to allotted sections regardless of requested class.
        $allotted = $this->allottedSectionIds($user);
        if ($allotted->isEmpty()) {
            return []; // no classes → no rows
        }

        $sessionId = AcademicSession::where('is_current', true)->value('id');
        if (!$sessionId) {
            return [];
        }

        $sectionScope = $allotted;
        if ($sectionId && $allotted->contains($sectionId)) {
            $sectionScope = collect([$sectionId]);
        } elseif ($classId) {
            $classSections = Section::where('school_class_id', $classId)->pluck('id');
            $sectionScope = $allotted->intersect($classSections)->values();
        }

        return StudentSession::where('academic_session_id', $sessionId)
            ->whereIn('section_id', $sectionScope)
            ->pluck('student_id')
            ->unique()
            ->values()
            ->all();
    }

    private function seesWholeSchool(User $user): bool
    {
        return $user->can('fees.due.view');
    }

    private function allottedSectionIds(User $user): Collection
    {
        return $user->staff ? $user->staff->getAllottedSectionIds() : collect();
    }

    private function filterLabel(Request $request): string
    {
        return match ($request->input('filter_type', 'all')) {
            'this_month'    => 'Due This Month',
            'this_quarter'  => 'Due This Quarter',
            'next_6_months' => 'Due Next 6 Months',
            'custom'        => 'Custom: up to ' . ($request->input('due_date') ?: 'N/A'),
            default         => 'Full Due (All Time)',
        };
    }
}

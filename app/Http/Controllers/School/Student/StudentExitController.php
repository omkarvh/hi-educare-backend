<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Student;

use App\Http\Controllers\Controller;
use App\Models\GeneratedDocument;
use App\Models\Student;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * TC & Exit — the office's view of who has left.
 *
 * Reads what already exists rather than adding a parallel workflow: certificates
 * are still printed by the certificate engine, exactly as before, and this module
 * reconciles the archive against the roll.
 *
 * The tab that justifies the module is PENDING: students a Transfer Certificate
 * was printed for who are still sitting on the active roster. Nothing in the
 * system could answer that before, and the answer is almost never "none".
 *
 * @see docs/student-exit-tc-plan.md §6
 */
class StudentExitController extends Controller
{
    private const TABS = ['pending', 'register', 'exited', 'suspended'];

    public function index(Request $request): View
    {
        Gate::authorize('student.disable.manage');

        $tab = in_array($request->get('tab'), self::TABS, true) ? $request->get('tab') : 'pending';
        $search = trim((string) $request->get('search', ''));

        $students = (match ($tab) {
            'register'  => $this->registerQuery($request, $search),
            'exited'    => $this->exitedQuery($search),
            'suspended' => $this->suspendedQuery($search),
            default     => $this->pendingQuery($search),
        })->paginate(25)->withQueryString();

        return view('school.student.exit.index', [
            'tab'          => $tab,
            'students'     => $students,
            'search'       => $search,
            'counts'       => $this->counts(),
            'exitType'     => $request->get('exit_type', ''),
            'pendingDocs'  => $tab === 'pending' ? $this->pendingDocuments($students->pluck('id')->all()) : collect(),
            'breakdown'    => $tab === 'register' ? $this->breakdown() : [],
        ]);
    }

    /**
     * CSV of the TC register — what an inspector or a board audit asks for.
     */
    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('student.disable.manage');

        $rows = $this->registerQuery($request, trim((string) $request->get('search', '')))->get();

        $filename = 'tc_exit_register_' . date('Y_m_d_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Admission No', 'Student Name', 'Exit Type', 'Leaving Date',
                'Last ' . term('class'), 'TC Number', 'TC Issued On', 'Reason', 'Recorded By',
            ]);

            foreach ($rows as $s) {
                fputcsv($out, [
                    $s->admission_no,
                    trim($s->first_name . ' ' . $s->last_name),
                    Student::exitTypeLabel($s->exit_type),
                    optional($s->leaving_date)->format('Y-m-d'),
                    optional($s->exitClass)->name,
                    $s->tc_number,
                    optional($s->tc_issued_on)->format('Y-m-d'),
                    $s->reason_for_leaving,
                    optional($s->exitedBy)->name,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    // ------------------------------------------------------------------ queries

    /**
     * Printed a TC, still on the roll. The reconciliation queue.
     *
     * `whereHas` rather than a join: a student may have several archived TCs
     * (a reprint, a corrected copy) and a join would list them once per document.
     */
    private function pendingQuery(string $search): Builder
    {
        return $this->base($search)
            ->where('status', Student::STATUS_ACTIVE)
            ->whereHas('generatedDocuments', fn ($q) => $q->exitDocuments()->where('status', 'active'))
            ->orderByDesc('id');
    }

    /** Everyone whose exit has been recorded — the register proper. */
    private function registerQuery(Request $request, string $search): Builder
    {
        $query = $this->base($search)
            ->exited()
            ->whereNotNull('exit_type')
            ->orderByDesc('leaving_date');

        if (($type = $request->get('exit_type')) && isset(Student::EXIT_TYPES[$type])) {
            $query->where('exit_type', $type);
        }

        if ($from = $request->get('from')) {
            $query->whereDate('leaving_date', '>=', $from);
        }

        if ($to = $request->get('to')) {
            $query->whereDate('leaving_date', '<=', $to);
        }

        return $query;
    }

    /**
     * Left or passed out, INCLUDING the older rows that predate the exit
     * workflow and therefore carry no `exit_type`. The register above excludes
     * those on purpose; this tab is where they surface so the office can
     * re-record them properly.
     */
    private function exitedQuery(string $search): Builder
    {
        return $this->base($search)->exited()->orderByDesc('id');
    }

    /** Temporary holds — expected back, enrollment intact. */
    private function suspendedQuery(string $search): Builder
    {
        return $this->base($search)
            ->where('status', Student::STATUS_INACTIVE)
            ->orderByDesc('id');
    }

    private function base(string $search): Builder
    {
        $query = Student::query()
            ->where('school_id', auth()->user()->school_id)
            ->with(['exitClass', 'exitedBy', 'currentSession.schoolClass']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('admission_no', 'like', "%{$search}%")
                  ->orWhere('tc_number', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    /**
     * The archived TC behind each pending row, so the list can link straight to
     * the document instead of making the clerk hunt the ledger for it.
     *
     * @return \Illuminate\Support\Collection<int, GeneratedDocument> keyed by student_id
     */
    private function pendingDocuments(array $studentIds)
    {
        if ($studentIds === []) {
            return collect();
        }

        return GeneratedDocument::query()
            ->where('school_id', auth()->user()->school_id)
            ->whereIn('student_id', $studentIds)
            ->where('status', 'active')
            ->exitDocuments()
            ->latest()
            ->get()
            ->keyBy('student_id');
    }

    /**
     * Why students are leaving, for the current academic session.
     *
     * Scoped to the session rather than all time on purpose: "we lost 40 students
     * to transfers" only means something against a year. Uses `exit_session_id`,
     * the snapshot taken at exit, so re-organising sessions later cannot move a
     * historical departure into a different year.
     *
     * @return array<string, array{label:string, badge:string, count:int}>
     */
    private function breakdown(): array
    {
        $sessionId = optional(auth()->user()->school?->currentSession())->id;

        $counts = Student::where('school_id', auth()->user()->school_id)
            ->whereNotNull('exit_type')
            ->when($sessionId, fn ($q) => $q->where('exit_session_id', $sessionId))
            ->selectRaw('exit_type, COUNT(*) as total')
            ->groupBy('exit_type')
            ->pluck('total', 'exit_type');

        $out = [];

        foreach (Student::EXIT_TYPES as $type => $meta) {
            $out[$type] = [
                'label' => $meta['label'],
                'badge' => $meta['badge'],
                'count' => (int) ($counts[$type] ?? 0),
            ];
        }

        return $out;
    }

    /** Tab badges. Cheap counts, no eager loading. */
    private function counts(): array
    {
        $schoolId = auth()->user()->school_id;

        return [
            'pending' => Student::where('school_id', $schoolId)
                ->where('status', Student::STATUS_ACTIVE)
                ->whereHas('generatedDocuments', fn ($q) => $q->exitDocuments()->where('status', 'active'))
                ->count(),
            'register' => Student::where('school_id', $schoolId)->exited()->whereNotNull('exit_type')->count(),
            'exited' => Student::where('school_id', $schoolId)->exited()->count(),
            'suspended' => Student::where('school_id', $schoolId)->where('status', Student::STATUS_INACTIVE)->count(),
        ];
    }
}

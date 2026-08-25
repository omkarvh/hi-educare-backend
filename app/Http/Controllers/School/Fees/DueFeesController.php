<?php

namespace App\Http\Controllers\School\Fees;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Fees\DueFeesQuery;
use App\Support\WhatsApp;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class DueFeesController extends Controller
{
    public function __construct(private DueFeesQuery $dueFees)
    {
    }

    public function index(Request $request)
    {
        $classes = SchoolClass::orderedByLevel()->get();
        $studentFees = collect(); // Initial empty load (table is AJAX-driven).

        return view('school.fees.due-fees.index', compact('classes', 'studentFees'));
    }

    /**
     * JSON data for the due-fees DataTable. One row PER STUDENT (all fee groups
     * aggregated) with an expandable per-group breakdown. Delegates the query to
     * {@see DueFeesQuery} so the web report and the staff-app API stay in lockstep.
     */
    public function dueFeesData(Request $request)
    {
        $demandDate = $this->dueFees->resolveDemandDate($request->input('filter_type', 'all'), $request->input('due_date'));
        $sectionId  = $request->filled('section_id') ? (int) $request->section_id : null;
        $studentIds = $request->filled('class_id') ? $this->dueFees->rosterIds((int) $request->class_id, $sectionId) : ($sectionId ? $this->dueFees->rosterIds(null, $sectionId) : null);

        // currentSession is the pinned session's enrolment row (pin-aware, no status
        // filter). Eager-loaded so the outcome badge below costs no extra query.
        $query = $this->dueFees->studentsQuery($demandDate, $studentIds)
            ->with('currentSession.academicSession');

        $sym        = config('school.currency_symbol');
        $schoolName = optional(auth()->user()->school)->name ?? config('app.name');

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('admission_no', fn ($s) => $s->admission_no ?: 'N/A')
            ->filterColumn('admission_no', function ($query, $keyword) {
                $query->where('students.admission_no', 'LIKE', "%{$keyword}%");
            })
            ->addColumn('student_name', function ($s) {
                $name = e(trim($s->first_name . ' ' . $s->last_name) ?: 'N/A');

                // How this student's year ended. Silent while they are still studying,
                // so the live list is unchanged; on a closed year it says plainly why a
                // student is showing dues against a class they have already left.
                $status = $s->currentSession?->status;
                if ($status && $status !== \App\Models\StudentSession::STATUS_ACTIVE) {
                    $name .= ' <span class="badge badge-' . \App\Models\StudentSession::outcomeBadge($status) . '">'
                        . e(\App\Models\StudentSession::outcomeLabel($status)) . '</span>';
                }

                return $name;
            })
            ->filterColumn('student_name', function ($query, $keyword) {
                $query->whereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$keyword}%"]);
            })
            ->orderColumn('student_name', 'first_name $1')
            ->addColumn('parent_name', fn ($s) => $s->parent_name ?: 'N/A')
            ->filterColumn('parent_name', function ($query, $keyword) {
                $query->where('father_name', 'LIKE', "%{$keyword}%")
                    ->orWhere('mother_name', 'LIKE', "%{$keyword}%")
                    ->orWhere('guardian_name', 'LIKE', "%{$keyword}%");
            })
            ->addColumn('fee_group_name', function ($s) {
                $n = (int) ($s->agg_groups ?? 0);
                return $n . ' fee group' . ($n === 1 ? '' : 's');
            })
            ->addColumn('due_date_formatted', fn ($s) => $this->dueFees->formatDateRange($s->agg_min_date, $s->agg_max_date))
            ->orderColumn('due_date_formatted', 'agg_min_date $1')
            ->addColumn('total_amount_formatted', fn ($s) => $sym . number_format($s->agg_total ?? 0, 2))
            ->orderColumn('total_amount', 'agg_total $1')
            ->addColumn('paid_amount_formatted', fn ($s) => $sym . number_format($s->agg_paid ?? 0, 2))
            ->orderColumn('paid_amount', 'agg_paid $1')
            ->addColumn('discount_amount_formatted', fn ($s) => $sym . number_format($s->agg_discount ?? 0, 2))
            ->orderColumn('discount_amount', 'agg_discount $1')
            ->addColumn('due_amount_formatted', fn ($s) => $sym . number_format($s->agg_due ?? 0, 2))
            ->orderColumn('due_amount', 'agg_due $1')
            ->addColumn('details_html', fn ($s) => $this->buildBreakdownHtml($s, $demandDate, $sym))
            ->addColumn('actions', function ($s) use ($sym, $schoolName) {
                $due = $sym . number_format($s->agg_due ?? 0, 2);
                $message = "Hi, this is a reminder from {$schoolName} that a fee payment of {$due} is due for "
                    . trim($s->first_name . ' ' . $s->last_name) . " (Adm. No: {$s->admission_no}). "
                    . "Please arrange payment at your earliest convenience.";

                return WhatsApp::button($s->parent_phone, $message);
            })
            ->rawColumns(['details_html', 'student_name', 'actions'])
            ->make(true);
    }

    /**
     * Summary totals for the current filter — feeds the cards above the table.
     */
    public function dueFeesSummary(Request $request)
    {
        $demandDate = $this->dueFees->resolveDemandDate($request->input('filter_type', 'all'), $request->input('due_date'));
        $sectionId  = $request->filled('section_id') ? (int) $request->section_id : null;
        $studentIds = $request->filled('class_id') ? $this->dueFees->rosterIds((int) $request->class_id, $sectionId) : ($sectionId ? $this->dueFees->rosterIds(null, $sectionId) : null);
        $sym        = config('school.currency_symbol');

        $s = $this->dueFees->summary($demandDate, $studentIds);

        // Percentages are against Total Demand (= Collected + Discount + Outstanding).
        $base = $s['total'];
        $pct  = fn ($v) => $base > 0 ? number_format(($v / $base) * 100, 1) . '%' : '0%';

        return response()->json([
            'students'     => number_format($s['students']),
            'total'        => $sym . number_format($s['total'], 2),
            'paid'         => $sym . number_format($s['paid'], 2),
            'discount'     => $sym . number_format($s['discount'], 2),
            'due'          => $sym . number_format($s['due'], 2),
            'paid_pct'     => $pct($s['paid']),
            'discount_pct' => $pct($s['discount']),
            'due_pct'      => $pct($s['due']),
        ]);
    }

    /** Render the shared breakdown array as the expandable HTML sub-table. */
    private function buildBreakdownHtml(Student $student, ?Carbon $demandDate, string $sym): string
    {
        $rows = '';
        foreach ($this->dueFees->breakdown($student, $demandDate) as $r) {
            $name = e($r['fee_group']);
            $rows .= "<tr>"
                . "<td>{$name}</td>"
                . "<td>{$r['due_date']}</td>"
                . "<td class='text-right'>{$sym}" . number_format($r['total'], 2) . "</td>"
                . "<td class='text-right'>{$sym}" . number_format($r['paid'], 2) . "</td>"
                . "<td class='text-right'>{$sym}" . number_format($r['discount'], 2) . "</td>"
                . "<td class='text-right text-danger'>{$sym}" . number_format($r['due'], 2) . "</td>"
                . "</tr>";
        }

        return "<div class='p-2 bg-light'><table class='table table-sm table-bordered mb-0 bg-white'>"
            . "<thead><tr>"
            . "<th>Fee Group</th><th>Due Date</th>"
            . "<th class='text-right'>Total</th><th class='text-right'>Paid</th>"
            . "<th class='text-right'>Discount</th><th class='text-right'>Due</th>"
            . "</tr></thead><tbody>{$rows}</tbody></table></div>";
    }
}

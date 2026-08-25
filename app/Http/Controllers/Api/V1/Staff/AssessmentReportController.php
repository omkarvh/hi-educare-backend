<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Enums\Assessment\AssessmentType;
use App\Http\Controllers\Api\V1\Staff\Concerns\ChecksAssessmentModule;
use App\Http\Controllers\Controller;
use App\Http\Controllers\School\Assessment\Concerns\ScopesAssessmentAudience;
use App\Models\AssessmentOccurrence;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Assessment\AssessmentAnalytics;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Staff app — Continuous Assessment analytics, JSON mirror of the web
 * ReportController. Reuses AssessmentAnalytics; row-scope (teacher vs admin)
 * comes through the `created_by` filter just like the web.
 */
class AssessmentReportController extends Controller
{
    use ChecksAssessmentModule;
    use ScopesAssessmentAudience;
    use \App\Http\Controllers\Api\V1\Concerns\ScopesToCurrentSession;

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $this->ensureAssessmentModule($request);

            return $next($request);
        });
    }

    /** Form scaffolding for the report screens: classes + types (+ class subjects). */
    public function filters(Request $request): JsonResponse
    {
        $classId = $request->integer('class_id') ?: null;

        return response()->json([
            'data' => [
                'classes'  => $this->classesForUser($request->user())
                    ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values(),
                'subjects' => $this->subjectsForClass($request->user(), $classId)
                    ->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
                'types'    => collect(AssessmentType::options())
                    ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            ],
        ]);
    }

    /** Class overview: per-sitting stats, subject comparison, summary, student trend. */
    public function index(Request $request, AssessmentAnalytics $analytics): JsonResponse
    {
        $filters = $this->buildFilters($request);

        $sittings = $subjectComparison = $trend = [];
        $summary = ['sittings' => 0, 'class_avg' => null, 'best' => null];
        $students = collect();

        if ($filters['class_id']) {
            $sittings = $analytics->sittingOverview($filters);
            $subjectComparison = $analytics->subjectComparison($filters);
            $summary = $analytics->summary($sittings);
            $students = $this->classRoster($filters['class_id']);

            if ($request->filled('student_id')) {
                $trend = $analytics->studentTrend((int) $request->integer('student_id'), $filters);
            }
        }

        return response()->json([
            'data' => [
                'sittings'           => $sittings,
                'subject_comparison' => $subjectComparison,
                'summary'            => $summary,
                'trend'              => $trend,
                'students'           => $students->map(fn ($s) => [
                    'id'      => $s->id,
                    'name'    => trim(($s->first_name ?? '') . ' ' . ($s->last_name ?? '')),
                    'roll_no' => $s->roll_no,
                ])->values(),
            ],
        ]);
    }

    /** Single-student full progress report across all their assessments. */
    public function student(Request $request, AssessmentAnalytics $analytics): JsonResponse
    {
        $filters = $this->buildFilters($request);

        $students = $request->filled('class_id') ? $this->classRoster((int) $request->integer('class_id')) : collect();
        $student = null;
        $report = null;

        if ($request->filled('student_id')) {
            $student = Student::where('school_id', $request->user()->school_id)->find($request->integer('student_id'));
            if ($student) {
                $report = $analytics->studentReport($student->id, $filters);
            }
        }

        return response()->json([
            'data' => [
                'students' => $students->map(fn ($s) => [
                    'id'      => $s->id,
                    'name'    => trim(($s->first_name ?? '') . ' ' . ($s->last_name ?? '')),
                    'roll_no' => $s->roll_no,
                ])->values(),
                'student'  => $student ? [
                    'id'      => $student->id,
                    'name'    => trim(($student->first_name ?? '') . ' ' . ($student->last_name ?? '')),
                    'roll_no' => $student->roll_no,
                ] : null,
                'report'   => $report,
            ],
        ]);
    }

    /** Whole-class rank / merit list (overall or for one sitting). */
    public function ranking(Request $request, AssessmentAnalytics $analytics): JsonResponse
    {
        $filters = $this->rankingFilters($request);

        $occurrences = collect();
        $result = null;

        if ($filters['class_id']) {
            $occurrences = AssessmentOccurrence::query()
                ->whereHas('assessment', function ($q) use ($filters) {
                    $q->where('school_class_id', $filters['class_id'])
                        ->when($filters['created_by'], fn ($qq) => $qq->where('created_by', $filters['created_by']))
                        ->when($filters['subject_id'], fn ($qq) => $qq->where('subject_id', $filters['subject_id']));
                })
                ->with('assessment:id,title')
                ->orderByDesc('scheduled_date')
                ->get();

            $result = $analytics->classRanking($filters);
        }

        return response()->json([
            'data' => [
                'occurrences' => $occurrences->map(fn (AssessmentOccurrence $o) => [
                    'id'    => $o->id,
                    'label' => trim(optional($o->assessment)->title . ' — ' . optional($o->scheduled_date)->format('d M Y')),
                ])->values(),
                'result' => $result,
            ],
        ]);
    }

    // -- PDF / CSV exports (streamed; the app opens or shares the file) --------

    public function studentPdf(Request $request, AssessmentAnalytics $analytics): Response
    {
        $request->validate(['student_id' => 'required|integer']);
        $filters = $this->buildFilters($request);

        $student = Student::where('school_id', $request->user()->school_id)->findOrFail($request->integer('student_id'));
        $report = $analytics->studentReport($student->id, $filters);

        return Pdf::loadView('school.assessment.reports.student_pdf', [
            'student'     => $student,
            'report'      => $report,
            'school'      => $request->user()->school,
            'generatedAt' => Carbon::now()->format('d M Y, h:i A'),
        ])->setPaper('a4', 'portrait')->stream('student-report-' . $student->id . '.pdf');
    }

    public function rankingPdf(Request $request, AssessmentAnalytics $analytics): Response
    {
        $filters = $this->rankingFilters($request);
        abort_if(!$filters['class_id'], 400, 'Select a class first.');

        $occurrenceTitle = null;
        if (!empty($filters['occurrence_id'])) {
            $occ = AssessmentOccurrence::with('assessment:id,title')->find($filters['occurrence_id']);
            $occurrenceTitle = $occ ? trim(optional($occ->assessment)->title . ' — ' . optional($occ->scheduled_date)->format('d M Y')) : null;
        }

        return Pdf::loadView('school.assessment.reports.ranking_pdf', [
            'result'          => $analytics->classRanking($filters),
            'class'           => SchoolClass::find($filters['class_id']),
            'occurrenceTitle' => $occurrenceTitle,
            'school'          => $request->user()->school,
            'generatedAt'     => Carbon::now()->format('d M Y, h:i A'),
        ])->setPaper('a4', 'portrait')->stream('class-ranking.pdf');
    }

    public function exportPdf(Request $request, AssessmentAnalytics $analytics): Response
    {
        $filters = $this->buildFilters($request);
        abort_if(!$filters['class_id'], 400, 'Select a class first.');

        $sittings = $analytics->sittingOverview($filters);
        $subjectComparison = $analytics->subjectComparison($filters);

        return Pdf::loadView('school.assessment.reports.pdf', [
            'sittings'          => $sittings,
            'subjectComparison' => $subjectComparison,
            'summary'           => $analytics->summary($sittings),
            'class'             => SchoolClass::find($filters['class_id']),
            'school'            => $request->user()->school,
            'generatedAt'       => Carbon::now()->format('d M Y, h:i A'),
        ])->setPaper('a4', 'portrait')->stream('assessment-report.pdf');
    }

    public function exportCsv(Request $request, AssessmentAnalytics $analytics): StreamedResponse
    {
        $filters = $this->buildFilters($request);
        abort_if(!$filters['class_id'], 400, 'Select a class first.');

        $sittings = $analytics->sittingOverview($filters);

        return response()->streamDownload(function () use ($sittings) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Assessment', 'Type', 'Subject', 'Graded', 'Avg %', 'Highest', 'Lowest', 'Total', 'Pass %']);
            foreach ($sittings as $s) {
                fputcsv($out, [
                    $s['date'], $s['assessment'], $s['type'], $s['subject'],
                    $s['graded'], $s['avg_pct'] ?? '', $s['highest'] ?? '', $s['lowest'] ?? '',
                    $s['total_marks'], $s['pass_rate'] ?? '',
                ]);
            }
            fclose($out);
        }, 'assessment-report-' . now()->format('Ymd-His') . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    // ------------------------------------------------------------------

    private function buildFilters(Request $request): array
    {
        $user = $request->user();

        return [
            'class_id'   => $request->integer('class_id') ?: null,
            'subject_id' => $request->integer('subject_id') ?: null,
            'type'       => $request->input('type') ?: null,
            'from'       => $request->input('from') ?: null,
            'to'         => $request->input('to') ?: null,
            'created_by' => $user->can('assessment.marks.publish') ? null : optional($user->staff)->id,
            // Mobile API always reports on the CURRENT session.
            'session_id' => $this->currentSessionId(),
        ];
    }

    private function rankingFilters(Request $request): array
    {
        return $this->buildFilters($request) + [
            'occurrence_id' => $request->integer('occurrence_id') ?: null,
            'section_id'    => $request->integer('section_id') ?: null,
        ];
    }

    private function classRoster(int $classId)
    {
        $sessionId = $this->currentSessionId();

        return Student::whereNotExited($sessionId)
            ->whereHas('sessions', fn ($q) => $q->where('school_class_id', $classId)
                ->when($sessionId, fn ($qq) => $qq->where('academic_session_id', $sessionId)))
            ->orderByRaw('CAST(roll_no AS UNSIGNED), roll_no')
            ->get(['id', 'first_name', 'last_name', 'roll_no'])
            ->unique('id')
            ->values();
    }
}

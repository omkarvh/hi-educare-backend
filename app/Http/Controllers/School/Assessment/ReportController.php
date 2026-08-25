<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Assessment;

use App\Enums\Assessment\AssessmentType;
use App\Http\Controllers\Controller;
use App\Http\Controllers\School\Assessment\Concerns\ScopesAssessmentAudience;
use App\Models\AssessmentOccurrence;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\Assessment\AssessmentAnalytics;
use App\Support\AcademicContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    use ScopesAssessmentAudience;

    public function index(Request $request, AssessmentAnalytics $analytics): View
    {
        $filters = $this->filters($request);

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

        return view('school.assessment.reports.index', [
            'classes'           => $this->classesForUser($request->user()),
            'subjects'          => $this->subjectsForClass($request->user(), $filters['class_id']),
            'types'             => AssessmentType::options(),
            'students'          => $students,
            'sittings'          => $sittings,
            'subjectComparison' => $subjectComparison,
            'summary'           => $summary,
            'trend'             => $trend,
            'filters'           => $request->only(['class_id', 'subject_id', 'type', 'from', 'to', 'student_id']),
        ]);
    }

    /** Single-student full progress report across all their assessments. */
    public function student(Request $request, AssessmentAnalytics $analytics): View
    {
        $filters = $this->filters($request);

        $students = $request->filled('class_id') ? $this->classRoster((int) $request->integer('class_id')) : collect();
        $student = null;
        $report = null;

        if ($request->filled('student_id')) {
            $student = Student::where('school_id', $request->user()->school_id)->find($request->integer('student_id'));
            if ($student) {
                $report = $analytics->studentReport($student->id, $filters);
            }
        }

        return view('school.assessment.reports.student', [
            'classes'  => $this->classesForUser($request->user()),
            'subjects' => $this->subjectsForClass($request->user(), $filters['class_id']),
            'students' => $students,
            'student'  => $student,
            'report'   => $report,
            'filters'  => $request->only(['class_id', 'student_id', 'subject_id']),
        ]);
    }

    public function studentPdf(Request $request, AssessmentAnalytics $analytics): Response
    {
        $request->validate(['student_id' => 'required|integer']);
        $filters = $this->filters($request);

        $student = Student::where('school_id', $request->user()->school_id)->findOrFail($request->integer('student_id'));
        $report = $analytics->studentReport($student->id, $filters);

        return Pdf::loadView('school.assessment.reports.student_pdf', [
            'student'     => $student,
            'report'      => $report,
            'school'      => $request->user()->school,
            'generatedAt' => Carbon::now()->format('d M Y, h:i A'),
        ])->setPaper('a4', 'portrait')->stream('student-report-' . $student->id . '.pdf');
    }

    /** Whole-class rank / merit list (overall or for one sitting). */
    public function ranking(Request $request, AssessmentAnalytics $analytics): View
    {
        $filters = $this->rankingFilters($request);

        $occurrences = collect();
        $result = null;

        if ($filters['class_id']) {
            $occurrences = AssessmentOccurrence::query()
                ->whereHas('assessment', function ($q) use ($filters) {
                    $q->where('school_class_id', $filters['class_id'])
                        ->when($filters['session_id'], fn ($qq) => $qq->where('academic_session_id', $filters['session_id']))
                        ->when($filters['created_by'], fn ($qq) => $qq->where('created_by', $filters['created_by']))
                        ->when($filters['subject_id'], fn ($qq) => $qq->where('subject_id', $filters['subject_id']));
                })
                ->with('assessment:id,title')
                ->orderByDesc('scheduled_date')
                ->get();

            $result = $analytics->classRanking($filters);
        }

        return view('school.assessment.reports.ranking', [
            'classes'     => $this->classesForUser($request->user()),
            'subjects'    => $this->subjectsForClass($request->user(), $filters['class_id']),
            'occurrences' => $occurrences,
            'result'      => $result,
            'filters'     => $request->only(['class_id', 'subject_id', 'occurrence_id', 'from', 'to']),
        ]);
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

    private function rankingFilters(Request $request): array
    {
        return $this->filters($request) + [
            'occurrence_id' => $request->integer('occurrence_id') ?: null,
            'section_id'    => $request->integer('section_id') ?: null,
        ];
    }

    public function exportPdf(Request $request, AssessmentAnalytics $analytics): Response
    {
        $filters = $this->filters($request);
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
        $filters = $this->filters($request);
        abort_if(!$filters['class_id'], 400, 'Select a class first.');

        $sittings = $analytics->sittingOverview($filters);

        return response()->streamDownload(function () use ($sittings) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Assessment', 'Type', term('subject'), 'Graded', 'Avg %', 'Highest', 'Lowest', 'Total', 'Pass %']);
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

    private function filters(Request $request): array
    {
        $user = $request->user();

        return [
            'class_id'   => $request->integer('class_id') ?: null,
            'subject_id' => $request->integer('subject_id') ?: null,
            'type'       => $request->input('type') ?: null,
            'from'       => $request->input('from') ?: null,
            'to'         => $request->input('to') ?: null,
            // Teachers are scoped to their own assessments; admins/coordinators see all.
            'created_by' => $user->can('assessment.marks.publish') ? null : optional($user->staff)->id,
            // Strict session scope: pinned session > current session (null = unscoped).
            'session_id' => AcademicContext::effectiveId(),
        ];
    }

    private function classRoster(int $classId)
    {
        $sessionId = AcademicContext::effectiveId();

        $enr = Student::ENROLLMENT_ALIAS;

        return Student::onRegister($sessionId)
            ->withoutExited()
            ->where("{$enr}.school_class_id", $classId)
            ->orderByRaw('CAST(students.roll_no AS UNSIGNED), students.roll_no')
            ->get(['students.id', 'students.first_name', 'students.last_name', 'students.roll_no'])
            ->unique('id')
            ->values();
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Exam;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamMarkDistribution;
use App\Models\ExamSchedule;
use App\Models\ExamType;
use App\Models\Grade;
use App\Models\ReportCardSetup;
use App\Models\StudentUploadedMarksheet;
use App\Support\AcademicContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class ExamDashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today();

        // Default empty values for graceful degradation.
        $totalExams = 0;
        $sessionExams = 0;
        $upcomingExamsCount = 0;
        $ongoingExamsCount = 0;
        $totalDistributions = 0;
        $scoredDistributions = 0;
        $marksEntryPct = 0;
        $publishedSetups = 0;
        $publishedUploads = 0;
        $examTypesCount = 0;
        $gradesCount = 0;
        $reportSetupsCount = 0;
        $uploadedMarksheetsCount = 0;
        $schedulesCount = 0;
        $trendLabels = [];
        $trendCounts = [];
        $examTypeBreakdown = collect();
        $attendanceBreakdown = collect();
        $examProgress = collect();
        $classPerformance = collect();
        $recentExams = collect();
        $upcomingExams = collect();

        try {
            $sessionId = AcademicContext::effectiveId();

            // Sub-select of exam ids in the effective session, reused by every
            // session-scoped stat below. Null session (no current year) = no filter.
            $sessionExamIds = Exam::forSession($sessionId)->select('id');

            // --- Primary stat cards -------------------------------------------
            $totalExams = Exam::count(); // labelled "all-time" in the view
            $sessionExams = $sessionId
                ? Exam::where('academic_session_id', $sessionId)->count()
                : $totalExams;
            $upcomingExamsCount = Exam::forSession($sessionId)
                ->whereDate('start_date', '>=', $today)
                ->count();
            $ongoingExamsCount = Exam::forSession($sessionId)
                ->whereDate('start_date', '<=', $today)
                ->whereDate('end_date', '>=', $today)
                ->count();

            // Marks-entry completion: distributions that have at least one mark.
            $totalDistributions = ExamMarkDistribution::whereIn('exam_id', $sessionExamIds)->count();
            $scoredDistributions = ExamMarkDistribution::whereIn('exam_id', $sessionExamIds)
                ->whereIn('id', function ($q) {
                    $q->select('exam_mark_distribution_id')->from('exam_marks');
                })->count();
            $marksEntryPct = $totalDistributions > 0
                ? round(($scoredDistributions / $totalDistributions) * 100, 1)
                : 0;

            $publishedSetups = ReportCardSetup::where('is_published', true)->count();
            $publishedUploads = StudentUploadedMarksheet::where('is_published', true)->count();

            // --- Operations quick stats ---------------------------------------
            $examTypesCount = ExamType::count();
            $gradesCount = Grade::count();
            $reportSetupsCount = ReportCardSetup::count();
            $uploadedMarksheetsCount = StudentUploadedMarksheet::whereIn('exam_id', $sessionExamIds)->count();
            $schedulesCount = ExamSchedule::whereIn('exam_id', $sessionExamIds)->count();

            // --- Upcoming exam schedule (next 15 days, line chart) ------------
            $trendDays = 15;
            $schedData = ExamSchedule::whereIn('exam_id', $sessionExamIds)->select(
                DB::raw('DATE(exam_date) as date'),
                DB::raw('COUNT(*) as total')
            )
                ->whereBetween('exam_date', [$today, $today->copy()->addDays($trendDays)])
                ->groupBy('date')
                ->pluck('total', 'date');

            for ($i = 0; $i <= $trendDays; $i++) {
                $date = $today->copy()->addDays($i);
                $trendLabels[] = $date->format('d M');
                $trendCounts[] = (int) ($schedData->get($date->format('Y-m-d'), 0));
            }

            // --- Distributions by exam type (doughnut) ------------------------
            $examTypeBreakdown = ExamMarkDistribution::join('exam_types', 'exam_mark_distributions.exam_type_id', '=', 'exam_types.id')
                ->whereIn('exam_mark_distributions.exam_id', $sessionExamIds)
                ->selectRaw('exam_types.name as label, COUNT(*) as total')
                ->groupBy('exam_types.name')
                ->orderByDesc('total')
                ->get();

            // --- Exam attendance breakdown (doughnut) -------------------------
            $attendanceBreakdown = ExamMark::join('exam_mark_distributions', 'exam_marks.exam_mark_distribution_id', '=', 'exam_mark_distributions.id')
                ->whereIn('exam_mark_distributions.exam_id', $sessionExamIds)
                ->selectRaw("COALESCE(NULLIF(TRIM(exam_marks.attendance_status), ''), 'Present') as label, COUNT(*) as total")
                ->groupBy('label')
                ->orderByDesc('total')
                ->get();

            // --- Marks-entry progress per exam (table) ------------------------
            $examProgress = Exam::query()
                ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->withCount('markDistributions')
                ->orderByDesc('start_date')
                ->take(8)
                ->get()
                ->map(function (Exam $exam) {
                    $total = (int) $exam->mark_distributions_count;
                    $scored = $total > 0
                        ? ExamMarkDistribution::where('exam_id', $exam->id)
                            ->whereIn('id', function ($q) {
                                $q->select('exam_mark_distribution_id')->from('exam_marks');
                            })->count()
                        : 0;

                    return [
                        'name'    => $exam->name,
                        'total'   => $total,
                        'scored'  => $scored,
                        'percent' => $total > 0 ? (int) round(($scored / $total) * 100) : 0,
                    ];
                });

            // --- Pass vs Fail by class (bar chart) ----------------------------
            $classPerformance = ExamMark::join('exam_mark_distributions', 'exam_marks.exam_mark_distribution_id', '=', 'exam_mark_distributions.id')
                ->join('school_classes', 'exam_mark_distributions.school_class_id', '=', 'school_classes.id')
                ->when($sessionId, function ($q) use ($sessionId) {
                    $q->join('exams', 'exam_mark_distributions.exam_id', '=', 'exams.id')
                        ->where('exams.academic_session_id', $sessionId);
                })
                ->whereRaw("LOWER(COALESCE(exam_marks.attendance_status, 'present')) NOT IN ('absent', 'a')")
                ->selectRaw('school_classes.name as label')
                ->selectRaw('SUM(CASE WHEN exam_marks.marks_obtained >= exam_mark_distributions.passing_marks THEN 1 ELSE 0 END) as passed')
                ->selectRaw('SUM(CASE WHEN exam_marks.marks_obtained < exam_mark_distributions.passing_marks THEN 1 ELSE 0 END) as failed')
                ->groupBy('school_classes.name')
                ->orderByRaw('MIN(' . \App\Models\SchoolClass::levelOrderSql() . ')')
                ->orderBy('school_classes.name')
                ->get();

            // --- Recent & upcoming exam lists ---------------------------------
            $recentExams = Exam::with('academicSession')
                ->forSession($sessionId)
                ->latest()
                ->take(6)
                ->get();

            $upcomingExams = Exam::with('academicSession')
                ->forSession($sessionId)
                ->whereDate('end_date', '>=', $today)
                ->orderBy('start_date')
                ->take(6)
                ->get();
        } catch (\Throwable $e) {
            Log::error('Exam Dashboard Error: ' . $e->getMessage());
            session()->flash('error', 'Unable to load all dashboard metrics. Please try again later.');
        }

        return view('school.exams.dashboard', compact(
            'totalExams',
            'sessionExams',
            'upcomingExamsCount',
            'ongoingExamsCount',
            'totalDistributions',
            'scoredDistributions',
            'marksEntryPct',
            'publishedSetups',
            'publishedUploads',
            'examTypesCount',
            'gradesCount',
            'reportSetupsCount',
            'uploadedMarksheetsCount',
            'schedulesCount',
            'trendLabels',
            'trendCounts',
            'examTypeBreakdown',
            'attendanceBreakdown',
            'examProgress',
            'classPerformance',
            'recentExams',
            'upcomingExams'
        ));
    }

    /**
     * In-app "Module Guide" — explains the Offline Examinations workflow.
     */
    public function guide(): View
    {
        return view('school.exams.guide');
    }
}

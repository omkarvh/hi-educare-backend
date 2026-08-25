<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamMarkDistribution;
use App\Models\ExamSchedule;
use App\Models\ExamType;
use App\Models\Grade;
use App\Models\ReportCardSetup;
use App\Models\StudentUploadedMarksheet;
use App\Support\AcademicContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OfflineExamDashboardController extends Controller
{
    /**
     * Get the offline exams dashboard metrics.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            $today = Carbon::today();

            $sessionId = AcademicContext::getSessionId()
                ?? optional(AcademicSession::where('is_current', true)->first())->id;

            // --- Primary stat cards -------------------------------------------
            $totalExams = Exam::where('school_id', $user->school_id)->count();
            $sessionExams = $sessionId
                ? Exam::where('school_id', $user->school_id)->where('academic_session_id', $sessionId)->count()
                : $totalExams;
            $upcomingExamsCount = Exam::where('school_id', $user->school_id)->whereDate('start_date', '>=', $today)->count();
            $ongoingExamsCount = Exam::where('school_id', $user->school_id)
                ->whereDate('start_date', '<=', $today)
                ->whereDate('end_date', '>=', $today)
                ->count();

            // Marks-entry completion
            $totalDistributions = ExamMarkDistribution::whereHas('exam', function ($q) use ($user) {
                $q->where('school_id', $user->school_id);
            })->count();

            $scoredDistributions = ExamMarkDistribution::whereHas('exam', function ($q) use ($user) {
                $q->where('school_id', $user->school_id);
            })->whereIn('id', function ($q) {
                $q->select('exam_mark_distribution_id')->from('exam_marks');
            })->count();

            $marksEntryPct = $totalDistributions > 0
                ? round(($scoredDistributions / $totalDistributions) * 100, 1)
                : 0;

            $publishedSetups = ReportCardSetup::where('school_id', $user->school_id)->where('is_published', true)->count();
            $publishedUploads = StudentUploadedMarksheet::where('school_id', $user->school_id)->where('is_published', true)->count();

            // --- Operations quick stats ---------------------------------------
            $examTypesCount = ExamType::where('school_id', $user->school_id)->count();
            $gradesCount = Grade::where('school_id', $user->school_id)->count();
            $reportSetupsCount = ReportCardSetup::where('school_id', $user->school_id)->count();
            $uploadedMarksheetsCount = StudentUploadedMarksheet::where('school_id', $user->school_id)->count();
            $schedulesCount = ExamSchedule::where('school_id', $user->school_id)->count();

            // --- Upcoming exam schedule (next 15 days, line chart) ------------
            $trendDays = 15;
            $schedData = ExamSchedule::where('school_id', $user->school_id)
                ->select(
                    DB::raw('DATE(exam_date) as date'),
                    DB::raw('COUNT(*) as total')
                )
                ->whereBetween('exam_date', [$today, $today->copy()->addDays($trendDays)])
                ->groupBy('date')
                ->pluck('total', 'date');

            $trendLabels = [];
            $trendCounts = [];
            for ($i = 0; $i <= $trendDays; $i++) {
                $date = $today->copy()->addDays($i);
                $trendLabels[] = $date->format('d M');
                $trendCounts[] = (int) ($schedData->get($date->format('Y-m-d'), 0));
            }

            // --- Distributions by exam type (doughnut) ------------------------
            $examTypeBreakdown = ExamMarkDistribution::join('exam_types', 'exam_mark_distributions.exam_type_id', '=', 'exam_types.id')
                ->join('exams', 'exam_mark_distributions.exam_id', '=', 'exams.id')
                ->where('exams.school_id', $user->school_id)
                ->selectRaw('exam_types.name as label, COUNT(*) as total')
                ->groupBy('exam_types.name')
                ->orderByDesc('total')
                ->get();

            // --- Exam attendance breakdown (doughnut) -------------------------
            $attendanceBreakdown = ExamMark::join('exam_mark_distributions', 'exam_marks.exam_mark_distribution_id', '=', 'exam_mark_distributions.id')
                ->join('exams', 'exam_mark_distributions.exam_id', '=', 'exams.id')
                ->where('exams.school_id', $user->school_id)
                ->selectRaw("COALESCE(NULLIF(TRIM(attendance_status), ''), 'Present') as label, COUNT(*) as total")
                ->groupBy('label')
                ->orderByDesc('total')
                ->get();

            // --- Marks-entry progress per exam (table) ------------------------
            $examProgress = Exam::query()
                ->where('school_id', $user->school_id)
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
                ->join('exams', 'exam_mark_distributions.exam_id', '=', 'exams.id')
                ->where('exams.school_id', $user->school_id)
                ->when($sessionId, function ($q) use ($sessionId) {
                    $q->where('exams.academic_session_id', $sessionId);
                })
                ->whereRaw("LOWER(COALESCE(exam_marks.attendance_status, 'present')) NOT IN ('absent', 'a')")
                ->selectRaw('school_classes.name as label')
                ->selectRaw('SUM(CASE WHEN exam_marks.marks_obtained >= exam_mark_distributions.passing_marks THEN 1 ELSE 0 END) as passed')
                ->selectRaw('SUM(CASE WHEN exam_marks.marks_obtained < exam_mark_distributions.passing_marks THEN 1 ELSE 0 END) as failed')
                ->groupBy('school_classes.name')
                ->orderByRaw('MIN(' . \App\Models\SchoolClass::levelOrderSql() . ')')
                ->orderBy('school_classes.name')
                ->get()
                ->map(function ($item) {
                    return [
                        'label' => $item->label,
                        'passed' => (int) $item->passed,
                        'failed' => (int) $item->failed,
                    ];
                });

            // --- Recent & upcoming exam lists ---------------------------------
            $recentExams = Exam::where('school_id', $user->school_id)
                ->with('academicSession:id,name')
                ->latest()
                ->take(6)
                ->get()
                ->map(function ($exam) {
                    return [
                        'id' => $exam->id,
                        'name' => $exam->name,
                        'session' => $exam->academicSession->name ?? null,
                        'start_date' => $exam->start_date ? $exam->start_date->format('d M, Y') : null,
                    ];
                });

            $upcomingExams = Exam::where('school_id', $user->school_id)
                ->with('academicSession:id,name')
                ->whereDate('end_date', '>=', $today)
                ->orderBy('start_date')
                ->take(6)
                ->get()
                ->map(function ($exam) {
                    return [
                        'id' => $exam->id,
                        'name' => $exam->name,
                        'session' => $exam->academicSession->name ?? null,
                        'start_date' => $exam->start_date ? $exam->start_date->format('d M, Y') : null,
                    ];
                });

            return response()->json([
                'success' => true,
                'data' => [
                    'sessionExams' => $sessionExams,
                    'upcomingExamsCount' => $upcomingExamsCount,
                    'ongoingExamsCount' => $ongoingExamsCount,
                    'totalDistributions' => $totalDistributions,
                    'scoredDistributions' => $scoredDistributions,
                    'marksEntryPct' => $marksEntryPct,
                    'publishedSetups' => $publishedSetups,
                    'publishedUploads' => $publishedUploads,
                    'examTypesCount' => $examTypesCount,
                    'gradesCount' => $gradesCount,
                    'reportSetupsCount' => $reportSetupsCount,
                    'uploadedMarksheetsCount' => $uploadedMarksheetsCount,
                    'schedulesCount' => $schedulesCount,
                    'trendLabels' => $trendLabels,
                    'trendCounts' => $trendCounts,
                    'examTypeBreakdown' => $examTypeBreakdown,
                    'attendanceBreakdown' => $attendanceBreakdown,
                    'examProgress' => $examProgress,
                    'classPerformance' => $classPerformance,
                    'recentExams' => $recentExams,
                    'upcomingExams' => $upcomingExams,
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Staff App Offline Exam Dashboard Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Unable to load exam dashboard data.'
            ], 500);
        }
    }
}

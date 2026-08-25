<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Osm;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\OsmAnswerSheet;
use App\Models\OsmSession;
use App\Models\Staff;
use App\Support\AcademicContext;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class OsmDashboardController extends Controller
{
    /** Statuses that count as "done" for a sheet. */
    private const DONE = ['evaluated', 'moderation', 'finalized'];
    private const PENDING = ['pending', 'assigned', 'evaluating'];

    public function index(Request $request): View
    {
        $today = Carbon::today();

        // Graceful-degradation defaults.
        $totalSessions = 0;
        $sessionCount = 0;
        $activeSessions = 0;
        $completedSessions = 0;
        $totalSheets = 0;
        $pendingSheets = 0;
        $evaluatedToday = 0;
        $rejectedSheets = 0;
        $avgEvalMinutes = null;
        $avgScorePct = null;
        $progressPct = 0;
        $statusBreakdown = collect();
        $sheetStatusBreakdown = collect();
        $trend = collect();
        $topEvaluators = collect();
        $attention = collect();
        $classes = collect();
        $recentSessions = new LengthAwarePaginator([], 0, 10);

        try {
            $sessionId = AcademicContext::getSessionId()
                ?? optional(AcademicSession::where('is_current', true)->first())->id;

            // Scope every widget to the effective (pin > current) session; sheets
            // follow via an osm_session_id sub-select (same pattern as ExamDashboard).
            $forSession = fn ($q) => $q->when($sessionId, fn ($qq) => $qq->where('academic_session_id', $sessionId));
            $sheetScope = fn ($q) => $q->when($sessionId, fn ($qq) => $qq->whereIn(
                'osm_session_id',
                OsmSession::where('academic_session_id', $sessionId)->select('id')
            ));

            $totalSessions = OsmSession::count();
            $sessionCount = $forSession(OsmSession::query())->count();
            $activeSessions = $forSession(OsmSession::query())->whereIn('status', ['uploading', 'ready', 'evaluating', 'moderation'])->count();
            $completedSessions = $forSession(OsmSession::query())->where('status', 'completed')->count();

            $totalSheets = $sheetScope(OsmAnswerSheet::query())->count();
            $pendingSheets = $sheetScope(OsmAnswerSheet::query())->whereIn('status', self::PENDING)->count();
            $evaluatedSheets = $sheetScope(OsmAnswerSheet::query())->whereIn('status', self::DONE)->count();
            $rejectedSheets = $sheetScope(OsmAnswerSheet::query())->where('status', 'rejected')->count();
            $progressPct = $totalSheets > 0 ? (int) round($evaluatedSheets / $totalSheets * 100) : 0;

            $evaluatedToday = $sheetScope(OsmAnswerSheet::query())->whereDate('evaluated_at', $today)->count();

            $avgSeconds = $sheetScope(OsmAnswerSheet::query())->whereNotNull('evaluation_time_seconds')
                ->where('evaluation_time_seconds', '>', 0)
                ->avg('evaluation_time_seconds');
            $avgEvalMinutes = $avgSeconds ? round((float) $avgSeconds / 60, 1) : null;

            // Average achieved score as a % of paper max (finalized/evaluated sheets).
            $pct = OsmAnswerSheet::query()
                ->join('osm_sessions', 'osm_answer_sheets.osm_session_id', '=', 'osm_sessions.id')
                ->when($sessionId, fn ($q) => $q->where('osm_sessions.academic_session_id', $sessionId))
                ->whereNotNull('osm_answer_sheets.total_score')
                ->where('osm_sessions.total_marks', '>', 0)
                ->avg(\DB::raw('osm_answer_sheets.total_score / osm_sessions.total_marks * 100'));
            $avgScorePct = $pct !== null ? round((float) $pct, 1) : null;

            $statusBreakdown = $forSession(OsmSession::query())->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')->pluck('total', 'status');

            $sheetStatusBreakdown = $sheetScope(OsmAnswerSheet::query())->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')->pluck('total', 'status');

            // 7-day "papers evaluated" trend (oldest → newest).
            $byDay = $sheetScope(OsmAnswerSheet::query())->whereNotNull('evaluated_at')
                ->where('evaluated_at', '>=', $today->copy()->subDays(6)->startOfDay())
                ->selectRaw('DATE(evaluated_at) as d, COUNT(*) as total')
                ->groupBy('d')->pluck('total', 'd');
            $trend = collect(range(6, 0))->map(function ($back) use ($today, $byDay) {
                $date = $today->copy()->subDays($back);
                return [
                    'label' => $date->format('D'),
                    'date'  => $date->format('M j'),
                    'count' => (int) ($byDay[$date->format('Y-m-d')] ?? 0),
                ];
            });

            $topEvaluators = $this->topEvaluators($sessionId);
            $attention = $this->needsAttention($today, $sessionId);

            $classes = \App\Models\SchoolClass::orderedByLevel()->get(['id', 'name']);
            $recentSessions = $this->recentSessions($request, $sessionId);
        } catch (\Throwable $e) {
            report($e);
        }

        return view('school.osm.dashboard', compact(
            'totalSessions', 'sessionCount', 'activeSessions', 'completedSessions',
            'totalSheets', 'pendingSheets', 'evaluatedToday', 'rejectedSheets',
            'avgEvalMinutes', 'avgScorePct', 'progressPct', 'statusBreakdown',
            'sheetStatusBreakdown', 'trend', 'topEvaluators', 'attention',
            'classes', 'recentSessions'
        ));
    }

    /** Top 5 evaluators by papers completed, with average time per paper. */
    private function topEvaluators(?int $sessionId): Collection
    {
        $rows = OsmAnswerSheet::query()
            ->when($sessionId, fn ($q) => $q->whereIn(
                'osm_session_id',
                OsmSession::where('academic_session_id', $sessionId)->select('id')
            ))
            ->whereNotNull('assigned_evaluator_id')
            ->whereIn('status', self::DONE)
            ->selectRaw('assigned_evaluator_id, COUNT(*) as evaluated_count, AVG(NULLIF(evaluation_time_seconds,0)) as avg_seconds')
            ->groupBy('assigned_evaluator_id')
            ->orderByDesc('evaluated_count')
            ->limit(5)->get();

        if ($rows->isEmpty()) {
            return collect();
        }

        $names = Staff::with('user')->whereIn('id', $rows->pluck('assigned_evaluator_id'))
            ->get()->keyBy('id');

        return $rows->map(fn ($r) => [
            'name'   => $names[$r->assigned_evaluator_id]->user->name ?? 'Evaluator #' . $r->assigned_evaluator_id,
            'count'  => (int) $r->evaluated_count,
            'avgMin' => $r->avg_seconds ? round((float) $r->avg_seconds / 60, 1) : null,
        ]);
    }

    /** Active sessions still carrying pending papers — overdue ones first. */
    private function needsAttention(Carbon $today, ?int $sessionId): Collection
    {
        return OsmSession::with(['schoolClass', 'subject'])
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->whereIn('status', ['ready', 'evaluating', 'moderation'])
            ->withCount(['answerSheets as pending_count' => fn ($q) => $q->whereIn('status', self::PENDING)])
            ->having('pending_count', '>', 0)
            ->orderByRaw('evaluation_deadline IS NULL, evaluation_deadline ASC')
            ->limit(6)->get()
            ->map(fn ($s) => [
                'session'  => $s,
                'pending'  => (int) $s->pending_count,
                'overdue'  => $s->evaluation_deadline && $s->evaluation_deadline->lt($today),
                'deadline' => $s->evaluation_deadline,
            ]);
    }

    /** Paginated, filterable "all sessions" table for the dashboard. */
    private function recentSessions(Request $request, ?int $sessionId): LengthAwarePaginator
    {
        return OsmSession::with(['schoolClass', 'section', 'subject'])
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->withCount('answerSheets')
            ->withCount(['answerSheets as evaluated_sheets_count' => fn ($q) => $q->whereIn('status', self::DONE)])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('class_id'), fn ($q) => $q->where('school_class_id', $request->class_id))
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%' . $request->q . '%'))
            ->orderByDesc('created_at')
            ->paginate(10)->withQueryString();
    }

    public function guide(): View
    {
        return view('school.osm.guide');
    }
}

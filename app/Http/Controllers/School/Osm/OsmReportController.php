<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Osm;

use App\Http\Controllers\Controller;
use App\Models\OsmAnswerSheet;
use App\Models\OsmSession;
use App\Models\Staff;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Session-level OSM reporting + per-student evaluated view + PDF + evaluator stats.
 * Teachers are scoped to sessions within their allotment.
 */
class OsmReportController extends Controller
{
    public function index(Request $request): View
    {
        $sessions = $this->accessibleSessions();

        $session = null;
        $rows = collect();
        $summary = [];

        if ($request->filled('session_id')) {
            $session = OsmSession::with(['schoolClass', 'section', 'subject'])->findOrFail($request->integer('session_id'));
            $this->authorizeSession($session);
            [$rows, $summary] = $this->reportData($session);
        }

        return view('school.osm.reports.index', compact('sessions', 'session', 'rows', 'summary'));
    }

    public function studentResult(OsmAnswerSheet $answerSheet): View
    {
        $session = $answerSheet->session;
        $this->authorizeSession($session);

        $answerSheet->load(['student', 'assignedEvaluator.user']);
        $session->load('questions');
        $marks = $answerSheet->marks()->get()->keyBy('osm_question_id');

        return view('school.osm.reports.student', compact('session', 'answerSheet', 'marks'));
    }

    public function pdf(Request $request)
    {
        $session = OsmSession::with(['schoolClass', 'section', 'subject'])->findOrFail($request->integer('session_id'));
        $this->authorizeSession($session);

        [$rows, $summary] = $this->reportData($session);
        $school = $session->school;

        $pdf = Pdf::loadView('school.osm.reports.pdf', compact('session', 'rows', 'summary', 'school'))
            ->setPaper('a4', 'portrait');

        $name = 'OSM_Report_' . str()->slug($session->title) . '_' . now()->format('Ymd') . '.pdf';

        return $pdf->download($name);
    }

    public function evaluatorReport(OsmSession $session): View
    {
        $this->authorizeSession($session);

        $stats = $session->evaluatorAssignments()
            ->with('staff.user')
            ->get()
            ->map(function ($a) use ($session) {
                $sheets = $session->answerSheets()->where('assigned_evaluator_id', $a->staff_id);
                $evaluated = (clone $sheets)->whereIn('status', ['evaluated', 'moderation', 'finalized']);
                $avgSeconds = (clone $evaluated)->whereNotNull('evaluation_time_seconds')->avg('evaluation_time_seconds');
                $avgScore = (clone $evaluated)->whereNotNull('total_score')->avg('total_score');

                return [
                    'name'         => $a->staff?->user?->name ?? trim(($a->staff->first_name ?? '') . ' ' . ($a->staff->last_name ?? '')) ?: '—',
                    'assigned'     => $a->assigned_count,
                    'completed'    => (clone $evaluated)->count(),
                    'avg_minutes'  => $avgSeconds ? round((float) $avgSeconds / 60, 1) : null,
                    'avg_score'    => $avgScore ? round((float) $avgScore, 1) : null,
                ];
            });

        return view('school.osm.reports.evaluator', compact('session', 'stats'));
    }

    // ------------------------------------------------------------------

    /** @return array{0:\Illuminate\Support\Collection,1:array<string,mixed>} */
    private function reportData(OsmSession $session): array
    {
        $sheets = $session->answerSheets()
            ->with(['student:id,first_name,middle_name,last_name,roll_no,admission_no', 'assignedEvaluator.user'])
            ->orderBy('id')
            ->get();

        $rows = $sheets->map(fn (OsmAnswerSheet $s) => [
            'student'    => $s->student?->full_name ?? '—',
            'roll'       => $s->student->roll_no ?? '—',
            'admission'  => $s->student->admission_no ?? '—',
            'code'       => $s->code,
            'status'     => $s->status,
            'score'      => $s->total_score,
            'evaluator'  => $s->assignedEvaluator?->user?->name
                ?? trim(($s->assignedEvaluator->first_name ?? '') . ' ' . ($s->assignedEvaluator->last_name ?? '')) ?: '—',
            'sheet_id'   => $s->id,
        ]);

        $total = $rows->count();
        $evaluated = $rows->whereIn('status', ['evaluated', 'moderation', 'finalized']);
        $scored = $evaluated->whereNotNull('score');

        $summary = [
            'total'         => $total,
            'evaluated'     => $evaluated->count(),
            'pending'       => $rows->whereIn('status', ['pending', 'assigned', 'evaluating'])->count(),
            'rejected'      => $rows->where('status', 'rejected')->count(),
            'progress_pct'  => $total > 0 ? (int) round($evaluated->count() / $total * 100) : 0,
            'avg_score'     => $scored->count() ? round($scored->avg('score'), 1) : null,
            'highest'       => $scored->count() ? $scored->max('score') : null,
            'lowest'        => $scored->count() ? $scored->min('score') : null,
            'max_marks'     => (float) $session->total_marks,
        ];

        return [$rows, $summary];
    }

    private function restrictedStaff(): ?Staff
    {
        $user = Auth::user();

        return ($user->user_type === 'teacher' && $user->staff) ? $user->staff : null;
    }

    private function accessibleSessions()
    {
        $query = OsmSession::with('subject')->orderByDesc('created_at')->limit(100);

        if ($staff = $this->restrictedStaff()) {
            $sectionIds = $staff->getAllottedSectionIds();
            $classIds = $staff->getAllottedClassIds();
            $query->where(function ($q) use ($sectionIds, $classIds) {
                $q->whereIn('school_class_id', $classIds)
                    ->orWhereIn('section_id', $sectionIds);
            });
        }

        return $query->get();
    }

    private function authorizeSession(OsmSession $session): void
    {
        $staff = $this->restrictedStaff();
        if (!$staff) {
            return;
        }
        $allowed = ($session->section_id && $staff->getAllottedSectionIds()->contains($session->section_id))
            || ($session->school_class_id && $staff->getAllottedClassIds()->contains($session->school_class_id));

        abort_unless($allowed, 403, 'This session is outside your allotted classes.');
    }
}

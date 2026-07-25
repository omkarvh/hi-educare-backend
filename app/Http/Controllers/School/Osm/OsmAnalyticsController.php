<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Osm;

use App\Http\Controllers\Controller;
use App\Models\OsmMark;
use App\Models\OsmSession;
use App\Models\Staff;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Per-session analytics (Phase 4): score distribution, question difficulty, and
 * evaluator throughput. Teachers are scoped to their allotment.
 */
class OsmAnalyticsController extends Controller
{
    private const SCORED = ['evaluated', 'moderation', 'finalized'];

    public function show(OsmSession $session): View
    {
        $this->authorizeSession($session);
        $session->load(['schoolClass', 'section', 'subject', 'questions']);

        $maxMarks = (float) ($session->total_marks ?: $session->questions->sum('max_marks'));

        $scores = $session->answerSheets()
            ->whereIn('status', self::SCORED)
            ->whereNotNull('total_score')
            ->pluck('total_score');

        // Score distribution: 5 buckets by % of total marks.
        $buckets = ['0–20%' => 0, '20–40%' => 0, '40–60%' => 0, '60–80%' => 0, '80–100%' => 0];
        foreach ($scores as $score) {
            $pct = $maxMarks > 0 ? ($score / $maxMarks) * 100 : 0;
            $i = min(4, (int) ($pct / 20));
            $buckets[array_keys($buckets)[$i]]++;
        }
        $maxBucket = max(1, max($buckets));

        // Question difficulty: avg awarded vs max across all scored sheets.
        $sheetIds = $session->answerSheets()->whereIn('status', self::SCORED)->pluck('id');
        $avgByQuestion = OsmMark::whereIn('osm_answer_sheet_id', $sheetIds)
            ->whereNotNull('marks_awarded')
            ->selectRaw('osm_question_id, AVG(marks_awarded) as avg_marks, COUNT(*) as n')
            ->groupBy('osm_question_id')
            ->get()->keyBy('osm_question_id');

        $questionStats = $session->questions->map(function ($q) use ($avgByQuestion) {
            $row = $avgByQuestion->get($q->id);
            $avg = $row ? (float) $row->avg_marks : null;
            return [
                'number'  => $q->question_number,
                'label'   => $q->question_label,
                'max'     => (float) $q->max_marks,
                'avg'     => $avg !== null ? round($avg, 2) : null,
                'pct'     => ($avg !== null && $q->max_marks > 0) ? (int) round($avg / $q->max_marks * 100) : null,
                'answered' => $row ? (int) $row->n : 0,
            ];
        });

        $summary = [
            'scored'   => $scores->count(),
            'avg'      => $scores->count() ? round($scores->avg(), 1) : null,
            'avg_pct'  => ($scores->count() && $maxMarks > 0) ? (int) round($scores->avg() / $maxMarks * 100) : null,
            'highest'  => $scores->count() ? $scores->max() : null,
            'lowest'   => $scores->count() ? $scores->min() : null,
            'max'      => $maxMarks,
        ];

        return view('school.osm.reports.analytics', compact('session', 'buckets', 'maxBucket', 'questionStats', 'summary'));
    }

    private function authorizeSession(OsmSession $session): void
    {
        $user = Auth::user();
        $staff = ($user->user_type === 'teacher' && $user->staff) ? $user->staff : null;
        if (!$staff instanceof Staff) {
            return;
        }
        $allowed = ($session->section_id && $staff->getAllottedSectionIds()->contains($session->section_id))
            || ($session->school_class_id && $staff->getAllottedClassIds()->contains($session->school_class_id));

        abort_unless($allowed, 403, 'This session is outside your allotted classes.');
    }
}

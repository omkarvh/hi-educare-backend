<?php

declare(strict_types=1);

namespace App\Services\Assessment;

use App\Models\AssessmentOccurrence;
use App\Models\AssessmentResult;
use App\Models\Student;
use App\Support\AcademicContext;

/**
 * Read-only analytics over assessment_results, percentage-normalised so tests
 * with different total_marks are directly comparable. No new write paths.
 *
 * Every method takes the same filter array:
 *   ['class_id' (required), 'subject_id'?, 'type'?, 'from'?, 'to'?, 'created_by'?, 'session_id'?]
 * `created_by` is the row-scope hook — teachers pass their own staff id, admins
 * pass null to see the whole class. `session_id` scopes to one academic session
 * (web callers pass AcademicContext::effectiveId(); omit/null = all sessions).
 */
class AssessmentAnalytics
{
    /** One row per sitting with class stats (the per-sitting table + trend line). */
    public function sittingOverview(array $f): array
    {
        $occurrences = $this->occurrenceQuery($f)
            ->with(['assessment.subject', 'results'])
            ->orderBy('scheduled_date')
            ->get();

        return $occurrences->map(function (AssessmentOccurrence $occ) {
            $a = $occ->assessment;
            $graded = $occ->results
                ->where('attendance_status', 'present')
                ->filter(fn ($r) => $r->marks_obtained !== null);
            $count = $graded->count();
            $passing = $a?->passing_marks;

            return [
                'occurrence_id' => $occ->id,
                'date'          => $occ->scheduled_date?->format('d M Y'),
                'date_short'    => $occ->scheduled_date?->format('d M'),
                'assessment'    => $a?->title,
                'subject'       => $a?->subject?->name,
                'type'          => $a?->type?->label(),
                'graded'        => $count,
                'avg_pct'       => $count ? round($graded->avg('percentage'), 1) : null,
                'highest'       => $count ? (float) $graded->max('marks_obtained') : null,
                'lowest'        => $count ? (float) $graded->min('marks_obtained') : null,
                'total_marks'   => $a?->total_marks,
                'pass_rate'     => ($count && $passing !== null)
                    ? round($graded->filter(fn ($r) => $r->marks_obtained >= $passing)->count() / $count * 100, 1)
                    : null,
                'status'        => $occ->status?->value,
            ];
        })->all();
    }

    /** Average percentage per subject across the class (bar chart). */
    public function subjectComparison(array $f): array
    {
        return $this->resultQuery($f)
            ->with('occurrence.assessment.subject')
            ->get()
            ->groupBy(fn (AssessmentResult $r) => optional(optional(optional($r->occurrence)->assessment)->subject)->name ?? '—')
            ->map(fn ($grp, $name) => [
                'subject' => $name,
                'avg_pct' => round($grp->avg('percentage'), 1),
                'count'   => $grp->count(),
            ])
            ->sortByDesc('avg_pct')
            ->values()
            ->all();
    }

    /** A single student's percentage trend across sittings, oldest → newest (line chart). */
    public function studentTrend(int $studentId, array $f): array
    {
        return $this->resultQuery($f)
            ->where('student_id', $studentId)
            ->with('occurrence.assessment.subject')
            ->get()
            ->sortBy(fn (AssessmentResult $r) => optional($r->occurrence)->scheduled_date)
            ->values()
            ->map(fn (AssessmentResult $r) => [
                'date'       => optional(optional($r->occurrence)->scheduled_date)->format('d M'),
                'label'      => optional(optional($r->occurrence)->assessment)->title,
                'subject'    => optional(optional(optional($r->occurrence)->assessment)->subject)->name,
                'percentage' => $r->percentage,
            ])
            ->all();
    }

    /**
     * Full progress report for one student across ALL their assessments
     * (percentage-normalised). `created_by` still scopes teachers to their own
     * assessments; admins pass null to see the whole picture.
     *
     * @return array{timeline: array, subjects: array, summary: array}
     */
    public function studentReport(int $studentId, array $f): array
    {
        $results = AssessmentResult::query()
            ->where('student_id', $studentId)
            ->whereHas('occurrence.assessment', function ($q) use ($f) {
                $q->when(!empty($f['created_by']), fn ($qq) => $qq->where('created_by', $f['created_by']))
                    ->when(!empty($f['subject_id']), fn ($qq) => $qq->where('subject_id', $f['subject_id']))
                    ->when(!empty($f['session_id']), fn ($qq) => $qq->where('academic_session_id', $f['session_id']));
            })
            ->with([
                'occurrence:id,assessment_id,scheduled_date,status',
                'occurrence.assessment:id,title,type,subject_id,total_marks,passing_marks',
                'occurrence.assessment.subject:id,name',
            ])
            ->get()
            ->sortBy(fn (AssessmentResult $r) => optional($r->occurrence)->scheduled_date)
            ->values();

        $timeline = $results->map(function (AssessmentResult $r) {
            $a = optional($r->occurrence)->assessment;
            $absent = $r->attendance_status === 'absent';
            $passing = $a?->passing_marks;

            return [
                'date'       => optional(optional($r->occurrence)->scheduled_date)->format('d M Y'),
                'date_short' => optional(optional($r->occurrence)->scheduled_date)->format('d M'),
                'assessment' => $a?->title,
                'type'       => $a?->type?->label(),
                'subject'    => $a?->subject?->name,
                'marks'      => $absent ? null : $r->marks_obtained,
                'max'        => $r->max_marks,
                'percentage' => $absent ? null : $r->percentage,
                'absent'     => $absent,
                'passed'     => ($absent || $passing === null || $r->marks_obtained === null)
                    ? null : ($r->marks_obtained >= $passing),
                'published'  => optional($r->occurrence)->status?->value === 'published',
            ];
        })->all();

        $graded = $results->filter(fn (AssessmentResult $r) => $r->attendance_status !== 'absent' && $r->marks_obtained !== null);

        $subjects = $graded
            ->groupBy(fn (AssessmentResult $r) => optional(optional(optional($r->occurrence)->assessment)->subject)->name ?? '—')
            ->map(function ($grp, $name) {
                $sorted = $grp->sortBy(fn (AssessmentResult $r) => optional($r->occurrence)->scheduled_date);

                return [
                    'subject'  => $name,
                    'count'    => $grp->count(),
                    'avg_pct'  => round($grp->avg('percentage'), 1),
                    'best_pct' => round((float) $grp->max('percentage'), 1),
                    'last_pct' => round((float) optional($sorted->last())->percentage, 1),
                ];
            })
            ->sortByDesc('avg_pct')
            ->values()
            ->all();

        // Improvement trend: recent half vs earlier half of the graded timeline.
        $pcts = $graded->sortBy(fn (AssessmentResult $r) => optional($r->occurrence)->scheduled_date)
            ->pluck('percentage')->values();
        $trend = null;
        if ($pcts->count() >= 4) {
            $half = intdiv($pcts->count(), 2);
            $delta = round($pcts->slice($half)->avg() - $pcts->slice(0, $half)->avg(), 1);
            $trend = ['delta' => $delta, 'direction' => $delta > 1 ? 'up' : ($delta < -1 ? 'down' : 'flat')];
        }

        $summary = [
            'tests'     => $results->count(),
            'graded'    => $graded->count(),
            'absent'    => $results->where('attendance_status', 'absent')->count(),
            'avg_pct'   => $graded->isNotEmpty() ? round($graded->avg('percentage'), 1) : null,
            'best_pct'  => $graded->isNotEmpty() ? round((float) $graded->max('percentage'), 1) : null,
            'pass_rate' => $this->passRate($graded),
            'trend'     => $trend,
        ];

        return compact('timeline', 'subjects', 'summary');
    }

    /**
     * Whole-class rank list. Two modes:
     *   - sitting (occurrence_id set): rank students by that one test's %.
     *   - overall (default): rank by average % across the class's assessments
     *     in range. Every enrolled student is listed; those with no graded
     *     result appear unranked at the end.
     *
     * Filters: class_id (required), section_id?, subject_id?, from?, to?,
     * occurrence_id?, created_by? (teacher row-scope).
     *
     * @return array{ranked: array, unranked: array, mode: string, class_avg: float|null}
     */
    public function classRanking(array $f): array
    {
        $roster = $this->classRoster((int) $f['class_id'], $f['section_id'] ?? null);

        if (!empty($f['occurrence_id'])) {
            $values = AssessmentResult::query()
                ->where('assessment_occurrence_id', $f['occurrence_id'])
                ->get()
                ->keyBy('student_id');
            $mode = 'sitting';

            $rows = $roster->map(function (Student $s) use ($values) {
                $r = $values->get($s->id);
                $absent = $r && $r->attendance_status === 'absent';
                $pct = ($r && !$absent) ? $r->percentage : null;

                return $this->rankRow($s, $pct, [
                    'marks'  => $absent ? null : ($r->marks_obtained ?? null),
                    'max'    => $r->max_marks ?? null,
                    'absent' => (bool) $absent,
                    'tests'  => $r ? 1 : 0,
                ]);
            });
        } else {
            $rosterIds = $roster->pluck('id');
            $byStudent = AssessmentResult::query()
                ->whereIn('student_id', $rosterIds)
                ->whereNotNull('marks_obtained')
                ->where('attendance_status', 'present')
                ->whereHas('occurrence', function ($q) use ($f) {
                    $q->when(!empty($f['from']), fn ($qq) => $qq->whereDate('scheduled_date', '>=', $f['from']))
                        ->when(!empty($f['to']), fn ($qq) => $qq->whereDate('scheduled_date', '<=', $f['to']))
                        ->whereHas('assessment', fn ($qa) => $this->applyAssessmentFilters($qa, $f));
                })
                ->get()
                ->groupBy('student_id');
            $mode = 'overall';

            $rows = $roster->map(function (Student $s) use ($byStudent) {
                $grp = $byStudent->get($s->id);
                $pct = $grp ? round($grp->avg('percentage'), 1) : null;

                return $this->rankRow($s, $pct, [
                    'best'  => $grp ? round((float) $grp->max('percentage'), 1) : null,
                    'tests' => $grp ? $grp->count() : 0,
                ]);
            });
        }

        $withValue = $rows->filter(fn ($r) => $r['percentage'] !== null)->sortByDesc('percentage')->values();
        $classAvg = $withValue->isNotEmpty() ? round($withValue->avg('percentage'), 1) : null;

        // Standard competition ranking (1, 2, 2, 4 …).
        $rank = 0;
        $seen = 0;
        $prev = null;
        $ranked = $withValue->map(function ($row) use (&$rank, &$seen, &$prev) {
            $seen++;
            if ($prev === null || $row['percentage'] < $prev) {
                $rank = $seen;
            }
            $prev = $row['percentage'];
            $row['rank'] = $rank;

            return $row;
        })->all();

        $unranked = $rows->filter(fn ($r) => $r['percentage'] === null)
            ->sortBy('name')->values()->all();

        return ['ranked' => $ranked, 'unranked' => $unranked, 'mode' => $mode, 'class_avg' => $classAvg];
    }

    private function rankRow(Student $s, ?float $pct, array $extra): array
    {
        return array_merge([
            'student_id' => $s->id,
            'name'       => trim(($s->first_name ?? '') . ' ' . ($s->last_name ?? '')),
            'roll_no'    => $s->roll_no,
            'percentage' => $pct,
            'grade'      => self::gradeFor($pct),
        ], $extra);
    }

    /** Map a percentage to a grade band. Null for ungraded. */
    public static function gradeFor(?float $pct): ?array
    {
        if ($pct === null) {
            return null;
        }

        return match (true) {
            $pct >= 90 => ['letter' => 'A+', 'label' => 'Outstanding', 'badge' => 'pa-bg-emerald'],
            $pct >= 80 => ['letter' => 'A',  'label' => 'Excellent',   'badge' => 'pa-bg-emerald'],
            $pct >= 70 => ['letter' => 'B',  'label' => 'Very good',    'badge' => 'pa-bg-blue'],
            $pct >= 60 => ['letter' => 'C',  'label' => 'Good',         'badge' => 'pa-bg-sky'],
            $pct >= 50 => ['letter' => 'D',  'label' => 'Satisfactory', 'badge' => 'pa-bg-amber'],
            $pct >= 40 => ['letter' => 'E',  'label' => 'Needs work',   'badge' => 'pa-bg-amber'],
            default    => ['letter' => 'F',  'label' => 'Poor',         'badge' => 'pa-bg-rose'],
        };
    }

    /** Enrolled students of a class/section in the effective (pin > current) session. */
    private function classRoster(int $classId, ?int $sectionId = null)
    {
        $sessionId = AcademicContext::effectiveId();

        return Student::query()
            ->whereHas('sessions', function ($q) use ($classId, $sectionId, $sessionId) {
                $q->where('school_class_id', $classId)
                    ->when($sessionId, fn ($qq) => $qq->where('academic_session_id', $sessionId))
                    ->when($sectionId, fn ($qq) => $qq->where('section_id', $sectionId));
            })
            ->orderByRaw('CAST(roll_no AS UNSIGNED), roll_no')
            ->get(['id', 'first_name', 'last_name', 'roll_no', 'admission_no'])
            ->unique('id')
            ->values();
    }

    private function passRate($graded): ?float
    {
        $withPass = $graded->filter(fn (AssessmentResult $r) => optional(optional($r->occurrence)->assessment)->passing_marks !== null);
        if ($withPass->isEmpty()) {
            return null;
        }
        $passed = $withPass->filter(fn (AssessmentResult $r) => $r->marks_obtained >= $r->occurrence->assessment->passing_marks)->count();

        return round($passed / $withPass->count() * 100, 1);
    }

    /** Headline numbers for the summary cards. */
    public function summary(array $sittings): array
    {
        $withAvg = array_filter($sittings, fn ($s) => $s['avg_pct'] !== null);

        return [
            'sittings'   => count($sittings),
            'class_avg'  => $withAvg ? round(array_sum(array_column($withAvg, 'avg_pct')) / count($withAvg), 1) : null,
            'best'       => $withAvg ? max(array_column($withAvg, 'avg_pct')) : null,
        ];
    }

    // ------------------------------------------------------------------

    private function occurrenceQuery(array $f)
    {
        return AssessmentOccurrence::query()
            ->whereHas('assessment', fn ($q) => $this->applyAssessmentFilters($q, $f))
            ->when(!empty($f['from']), fn ($q) => $q->whereDate('scheduled_date', '>=', $f['from']))
            ->when(!empty($f['to']), fn ($q) => $q->whereDate('scheduled_date', '<=', $f['to']));
    }

    private function resultQuery(array $f)
    {
        return AssessmentResult::query()
            ->whereNotNull('marks_obtained')
            ->where('attendance_status', 'present')
            ->whereHas('occurrence', function ($q) use ($f) {
                $q->when(!empty($f['from']), fn ($qq) => $qq->whereDate('scheduled_date', '>=', $f['from']))
                    ->when(!empty($f['to']), fn ($qq) => $qq->whereDate('scheduled_date', '<=', $f['to']))
                    ->whereHas('assessment', fn ($qa) => $this->applyAssessmentFilters($qa, $f));
            });
    }

    private function applyAssessmentFilters($q, array $f): void
    {
        $q->where('school_class_id', $f['class_id'])
            ->when(!empty($f['session_id']), fn ($qq) => $qq->where('academic_session_id', $f['session_id']))
            ->when(!empty($f['subject_id']), fn ($qq) => $qq->where('subject_id', $f['subject_id']))
            ->when(!empty($f['type']), fn ($qq) => $qq->where('type', $f['type']))
            ->when(!empty($f['created_by']), fn ($qq) => $qq->where('created_by', $f['created_by']));
    }
}

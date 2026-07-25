<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamResult;
use Illuminate\Support\Collection;

/**
 * Reads the frozen exam_results snapshots and derives class-wise analytics:
 * pass %, division spread, averages, subject performance, and a merit list.
 * Powers both the admin "Result Analytics" screen and the internal staff API.
 */
class ResultAnalyticsService
{
    /**
     * Class/section analytics for an exam.
     *
     * @param string $rankBy 'total' | 'weighted'
     */
    public function classAnalytics(Exam $exam, ?int $classId = null, ?int $sectionId = null, string $rankBy = 'total'): array
    {
        $rankField = $rankBy === 'weighted' ? 'rank_weighted' : 'rank_total';

        $results = ExamResult::with('student:id,first_name,last_name,roll_no,admission_no')
            ->where('exam_id', $exam->id)
            ->where('is_current', true)
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->get();

        return [
            'exam'             => ['id' => $exam->id, 'name' => $exam->name],
            'rank_by'          => $rankBy,
            'summary'          => $this->summary($results),
            'division_spread'  => $this->divisionSpread($results),
            'subject_averages' => $this->subjectAverages($results),
            'merit'            => $this->merit($results, $rankField),
            'rows'             => $this->rows($results, $rankField),
        ];
    }

    /**
     * One student's current snapshot for an exam, as a structured array.
     */
    public function studentResult(Exam $exam, int $studentId): ?array
    {
        $result = ExamResult::with('student:id,first_name,last_name,roll_no,admission_no')
            ->where('exam_id', $exam->id)
            ->where('student_id', $studentId)
            ->where('is_current', true)
            ->first();

        if (!$result) {
            return null;
        }

        return [
            'exam'           => ['id' => $exam->id, 'name' => $exam->name],
            'student'        => $this->studentLabel($result),
            'total_obtained' => (float) $result->total_obtained,
            'total_max'      => (float) $result->total_max,
            'percentage'     => (float) $result->percentage,
            'overall_grade'  => $result->overall_grade,
            'division'       => $result->division,
            'result_status'  => $result->result_status,
            'rank_total'     => $result->rank_total,
            'rank_weighted'  => $result->rank_weighted,
            'version'        => $result->version,
            'subjects'       => $result->subjects_json ?? [],
        ];
    }

    // ── internals ────────────────────────────────────────────────────────────

    private function summary(Collection $results): array
    {
        $appeared = $results->where('result_status', '!=', 'absent');
        $appearedCount = $appeared->count();
        $percents = $appeared->pluck('percentage')->map(fn ($p) => (float) $p);

        return [
            'total'       => $results->count(),
            'appeared'    => $appearedCount,
            'absent'      => $results->where('result_status', 'absent')->count(),
            'passed'      => $results->where('result_status', 'pass')->count(),
            'compartment' => $results->where('result_status', 'compartment')->count(),
            'failed'      => $results->where('result_status', 'fail')->count(),
            'pass_pct'    => $appearedCount > 0
                ? round($results->where('result_status', 'pass')->count() / $appearedCount * 100, 1)
                : 0,
            'highest_pct' => $percents->max() ?? 0,
            'lowest_pct'  => $percents->min() ?? 0,
            'average_pct' => $percents->count() > 0 ? round($percents->avg(), 1) : 0,
        ];
    }

    private function divisionSpread(Collection $results): array
    {
        $spread = ['First' => 0, 'Second' => 0, 'Third' => 0, 'Fail' => 0];
        foreach ($results as $r) {
            $div = $r->division;
            if ($div && isset($spread[$div])) {
                $spread[$div]++;
            }
        }
        return $spread;
    }

    private function subjectAverages(Collection $results): array
    {
        $agg = [];
        foreach ($results as $r) {
            foreach (($r->subjects_json ?? []) as $subj) {
                if (!empty($subj['absent'])) {
                    continue;
                }
                $name = $subj['subject'] ?? 'Subject';
                $agg[$name] ??= ['name' => $name, 'sum' => 0.0, 'max_sum' => 0.0, 'count' => 0, 'highest' => 0.0];
                $agg[$name]['sum']     += (float) ($subj['obtained'] ?? 0);
                $agg[$name]['max_sum'] += (float) ($subj['max'] ?? 0);
                $agg[$name]['count']++;
                $agg[$name]['highest'] = max($agg[$name]['highest'], (float) ($subj['obtained'] ?? 0));
            }
        }

        return collect($agg)->map(function ($s) {
            $avg = $s['count'] > 0 ? $s['sum'] / $s['count'] : 0;
            $avgMax = $s['count'] > 0 ? $s['max_sum'] / $s['count'] : 0;
            return [
                'subject'     => $s['name'],
                'average'     => round($avg, 2),
                'average_max' => round($avgMax, 2),
                'average_pct' => $avgMax > 0 ? round($avg / $avgMax * 100, 1) : 0,
                'highest'     => round($s['highest'], 2),
                'count'       => $s['count'],
            ];
        })->sortByDesc('average_pct')->values()->all();
    }

    private function merit(Collection $results, string $rankField, int $limit = 10): array
    {
        return $results
            ->whereNotNull($rankField)
            ->sortBy($rankField)
            ->take($limit)
            ->map(fn ($r) => [
                'rank'       => $r->$rankField,
                'student'    => $this->studentLabel($r),
                'percentage' => (float) $r->percentage,
                'grade'      => $r->overall_grade,
            ])->values()->all();
    }

    private function rows(Collection $results, string $rankField): array
    {
        return $results
            ->sortBy(fn ($r) => $r->$rankField ?? PHP_INT_MAX)
            ->map(fn ($r) => [
                'student'        => $this->studentLabel($r),
                'total_obtained' => (float) $r->total_obtained,
                'total_max'      => (float) $r->total_max,
                'percentage'     => (float) $r->percentage,
                'grade'          => $r->overall_grade,
                'division'       => $r->division,
                'status'         => $r->result_status,
                'rank'           => $r->$rankField,
            ])->values()->all();
    }

    private function studentLabel(ExamResult $r): array
    {
        $s = $r->student;
        return [
            'id'           => $r->student_id,
            'name'         => $s ? trim($s->first_name . ' ' . $s->last_name) : 'Student #' . $r->student_id,
            'roll_no'      => $s->roll_no ?? null,
            'admission_no' => $s->admission_no ?? null,
        ];
    }
}

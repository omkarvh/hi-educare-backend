<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamMarkDistribution;
use App\Models\ExamResult;
use App\Models\Grade;
use App\Models\SchoolClass;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Computes the immutable "result of record" snapshot (exam_results) for an exam.
 *
 * The snapshot is per-exam. Both ranking policies are stored:
 *   - rank_total    : rank within the section by total marks obtained.
 *   - rank_weighted : rank within the section by percentage (handles unequal
 *                     maxima, e.g. absent subjects). The publication's
 *                     display_rank flag chooses which is shown.
 *
 * Immutability: a LOCKED current snapshot is never overwritten. Recomputing a
 * locked result writes a NEW version (a formal "Revised Result") and flips
 * is_current, preserving the prior version for audit.
 */
class ResultComputationService
{
    /**
     * Compute (and optionally publish/lock) snapshots for an exam.
     *
     * @param  int|null  $classId    restrict to one class (null = all classes in the exam)
     * @param  int|null  $sectionId  restrict to one section
     * @return int  number of student snapshots written
     */
    public function compute(
        Exam $exam,
        ?int $classId = null,
        ?int $sectionId = null,
        bool $publish = false,
        bool $lock = false,
        ?string $revisedReason = null,
    ): int {
        $sessionId = $exam->academic_session_id;
        $grades = Grade::where('school_id', $exam->school_id)
            ->orderBy('max_percentage', 'desc')->get();
        $maxCompartment = 2;

        // Enrolment rows for this exam's session.
        $enrolments = DB::table('student_session')
            ->where('academic_session_id', $sessionId)
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->get(['student_id', 'school_class_id', 'section_id']);

        if ($enrolments->isEmpty()) {
            return 0;
        }

        // Distributions for this exam, grouped by class then subject.
        $distByClass = ExamMarkDistribution::where('exam_id', $exam->id)
            ->get()
            ->groupBy('school_class_id');

        // Subjects per class (only classes that actually appear).
        $classIds = $enrolments->pluck('school_class_id')->unique()->filter()->values();
        $subjectsByClass = SchoolClass::with('subjects')
            ->whereIn('id', $classIds)->get()->keyBy('id');

        // All marks for these students for this exam, keyed by distribution id per student.
        $studentIds = $enrolments->pluck('student_id')->unique()->values();
        $distIds = ExamMarkDistribution::where('exam_id', $exam->id)->pluck('id');
        $marksByStudent = ExamMark::whereIn('student_id', $studentIds)
            ->whereIn('exam_mark_distribution_id', $distIds)
            ->get()
            ->groupBy('student_id');

        // Per-student elective choices, bulk-loaded so the subject filter below
        // costs no per-student queries. A student absent from this map has no
        // elective choice recorded and keeps every subject (fail-open).
        $electiveChoices = $this->electiveChoicesFor($studentIds, $sessionId);

        // 1. Build each student's computed figures.
        $computed = [];
        foreach ($enrolments as $row) {
            $class = $subjectsByClass->get($row->school_class_id);
            if (!$class) {
                continue;
            }
            $dists = ($distByClass->get($row->school_class_id) ?? collect())
                ->groupBy('subject_id');
            $marks = ($marksByStudent->get($row->student_id) ?? collect())
                ->keyBy('exam_mark_distribution_id');

            // Only the subjects THIS student sits — otherwise an elective they never
            // chose still carries class-level distributions, adding its full max with
            // zero obtained and wrecking their percentage, division and rank.
            $studentSubjects = $this->filterSubjects(
                $class->subjects, $electiveChoices[$row->student_id] ?? []
            );

            $computed[$row->student_id] = $this->computeStudent(
                $studentSubjects, $dists, $marks, $grades, $maxCompartment
            ) + [
                'school_class_id' => $row->school_class_id,
                'section_id'      => $row->section_id,
            ];
        }

        // 2. Rank within each section (group by class+section).
        $this->assignRanks($computed);

        // 3. Persist snapshots.
        $count = 0;
        foreach ($computed as $studentId => $data) {
            $this->persist($exam, (int) $studentId, $data, $publish, $lock, $revisedReason);
            $count++;
        }

        return $count;
    }

    // ── per-student computation ───────────────────────────────────────────────

    private function computeStudent(
        Collection $subjects,
        Collection $distsBySubject,
        Collection $marks,
        Collection $grades,
        int $maxCompartment,
    ): array {
        $totalObtained = 0.0;
        $totalMax = 0.0;
        $subjectsJson = [];
        $failed = [];
        $anyMarkPresent = false;
        $anyMarkEntered = false;

        foreach ($subjects as $subject) {
            $dists = $distsBySubject->get($subject->id);
            if (!$dists || $dists->isEmpty()) {
                continue;
            }

            $subjObtained = 0.0;
            $subjMax = 0.0;
            $subjPassing = 0.0;
            $subjAbsent = false;
            $subjHasMark = false;
            $components = [];

            foreach ($dists as $dist) {
                $subjMax += (float) $dist->max_marks;
                $subjPassing += (float) $dist->passing_marks;
                $mark = $marks->get($dist->id);
                $obtained = null;
                $absent = false;

                if ($mark) {
                    $anyMarkEntered = true;
                    $subjHasMark = true;
                    if ($mark->attendance_status === 'absent') {
                        $absent = true;
                        $subjAbsent = true;
                    } else {
                        $obtained = (float) $mark->marks_obtained;
                        $subjObtained += $obtained;
                        $anyMarkPresent = true;
                    }
                }

                $components[] = [
                    'exam_type_id' => $dist->exam_type_id,
                    'max'          => (float) $dist->max_marks,
                    'obtained'     => $obtained,
                    'absent'       => $absent,
                ];
            }

            $subjPercent = $subjMax > 0 ? ($subjObtained / $subjMax) * 100 : 0;
            $passed = !$subjAbsent && (!($subjHasMark) || $subjPassing <= 0 || $subjObtained >= $subjPassing);

            if ($subjHasMark && !$subjAbsent && $subjPassing > 0 && $subjObtained < $subjPassing) {
                $failed[] = $subject->name;
            }

            $subjectsJson[] = [
                'subject_id' => $subject->id,
                'subject'    => $subject->name,
                'components' => $components,
                'obtained'   => $subjObtained,
                'max'        => $subjMax,
                'grade'      => $this->gradeFor($subjPercent, $grades),
                'absent'     => $subjAbsent,
                'passed'     => $passed,
            ];

            if (!$subjAbsent) {
                $totalObtained += $subjObtained;
                $totalMax += $subjMax;
            }
        }

        $percentage = $totalMax > 0 ? round(($totalObtained / $totalMax) * 100, 2) : 0;

        // Result status.
        if ($anyMarkEntered && !$anyMarkPresent) {
            $status = 'absent';
        } elseif (empty($failed)) {
            $status = 'pass';
        } elseif (count($failed) <= $maxCompartment) {
            $status = 'compartment';
        } else {
            $status = 'fail';
        }

        return [
            'total_obtained' => round($totalObtained, 2),
            'total_max'      => round($totalMax, 2),
            'percentage'     => $percentage,
            'overall_grade'  => $this->gradeFor($percentage, $grades),
            'result_status'  => $status,
            'division'       => $this->divisionFor($percentage, $status),
            'subjects_json'  => $subjectsJson,
        ];
    }

    /**
     * Assign rank_total (by marks) and rank_weighted (by percentage) within
     * each class+section group, using tie-aware ("1,1,3") ranking.
     */
    private function assignRanks(array &$computed): void
    {
        $groups = [];
        foreach ($computed as $studentId => $data) {
            $key = $data['school_class_id'] . '_' . $data['section_id'];
            $groups[$key][] = $studentId;
        }

        foreach ($groups as $studentIds) {
            $this->rankBy($computed, $studentIds, 'total_obtained', 'rank_total');
            $this->rankBy($computed, $studentIds, 'percentage', 'rank_weighted');
        }
    }

    private function rankBy(array &$computed, array $studentIds, string $scoreKey, string $rankKey): void
    {
        // Only rank students who actually attempted (status not absent and total_max > 0).
        $scores = [];
        foreach ($studentIds as $sid) {
            if ($computed[$sid]['result_status'] === 'absent' || $computed[$sid]['total_max'] <= 0) {
                $computed[$sid][$rankKey] = null;
                continue;
            }
            $scores[$sid] = (float) $computed[$sid][$scoreKey];
        }

        arsort($scores);

        $rank = 0;
        $seen = 0;
        $lastScore = null;
        foreach ($scores as $sid => $score) {
            $seen++;
            if ($lastScore === null || abs($score - $lastScore) > 0.001) {
                $rank += $seen;
                $seen = 0;
            }
            $computed[$sid][$rankKey] = $rank;
            $lastScore = $score;
        }
    }

    // ── persistence with versioning ─────────────────────────────────────────────

    private function persist(
        Exam $exam,
        int $studentId,
        array $data,
        bool $publish,
        bool $lock,
        ?string $revisedReason,
    ): void {
        $current = ExamResult::where('exam_id', $exam->id)
            ->where('student_id', $studentId)
            ->where('is_current', true)
            ->first();

        $payload = [
            'school_id'       => $exam->school_id,
            'exam_id'         => $exam->id,
            'student_id'      => $studentId,
            'school_class_id' => $data['school_class_id'],
            'section_id'      => $data['section_id'],
            'total_max'       => $data['total_max'],
            'total_obtained'  => $data['total_obtained'],
            'percentage'      => $data['percentage'],
            'overall_grade'   => $data['overall_grade'],
            'result_status'   => $data['result_status'],
            'division'        => $data['division'],
            'rank_total'      => $data['rank_total'] ?? null,
            'rank_weighted'   => $data['rank_weighted'] ?? null,
            'subjects_json'   => $data['subjects_json'],
            'computed_at'     => now(),
        ];

        // Revised Result: a locked snapshot is superseded by a new version.
        if ($current && $current->locked) {
            $current->update(['is_current' => false]);
            ExamResult::create($payload + [
                'version'        => $current->version + 1,
                'is_current'     => true,
                'revised_reason' => $revisedReason ?? 'Marks correction after lock',
                'published'      => $publish || $current->published,
                'locked'         => $lock,
            ]);
            return;
        }

        if ($current) {
            $current->update($payload + [
                'published' => $publish || $current->published,
                'locked'    => $lock || $current->locked,
            ]);
            return;
        }

        ExamResult::create($payload + [
            'version'    => 1,
            'is_current' => true,
            'published'  => $publish,
            'locked'     => $lock,
        ]);
    }

    // ── helpers ────────────────────────────────────────────────────────────────

    /**
     * A class's subjects reduced to the ones a single student sits: compulsory
     * (and untyped) subjects always, electives only if the student chose one.
     *
     * $chosen is that student's chosen elective subject ids; an EMPTY array means
     * "no elective choice recorded" and returns every subject unchanged, so a
     * class that never used electives computes exactly as it did before.
     *
     * Mirrors Student::takesExamSubject() — kept inline here because compute()
     * bulk-loads choices for the whole cohort to avoid per-student queries.
     */
    private function filterSubjects(Collection $subjects, array $chosen): Collection
    {
        if (empty($chosen)) {
            return $subjects;
        }

        return $subjects->filter(
            fn ($subject) => ($subject->type ?? null) !== 'elective'
                || in_array((int) $subject->id, $chosen, true)
        )->values();
    }

    /**
     * Bulk map of student_id → chosen elective subject ids for the session,
     * drawn from both elective systems (Assign Electives pivot first, CBC track
     * as fallback) so it matches Student::enrolledElectiveSubjectIds(). Students
     * with no recorded choice are simply absent from the map.
     *
     * @param  Collection<int, int>  $studentIds
     * @return array<int, int[]>
     */
    private function electiveChoicesFor(Collection $studentIds, int $sessionId): array
    {
        if ($studentIds->isEmpty()) {
            return [];
        }

        // System A — the general Assign Electives screen.
        $map = DB::table('student_elective_subjects')
            ->where('academic_session_id', $sessionId)
            ->whereIn('student_id', $studentIds)
            ->get(['student_id', 'subject_id'])
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->pluck('subject_id')->map(fn ($v) => (int) $v)->all())
            ->all();

        // System B — CBC track electives, only for students with no System-A rows.
        $missing = $studentIds->reject(fn ($id) => !empty($map[$id]))->values();
        if ($missing->isNotEmpty()) {
            \App\Models\StudentCbcTrack::whereIn('student_id', $missing)
                ->get(['student_id', 'elective_subject_ids'])
                ->each(function ($track) use (&$map) {
                    $ids = array_map('intval', (array) ($track->elective_subject_ids ?? []));
                    if (!empty($ids)) {
                        $map[$track->student_id] = $ids;
                    }
                });
        }

        return $map;
    }

    private function gradeFor(float $percentage, Collection $grades): ?string
    {
        foreach ($grades as $grade) {
            if ($percentage >= $grade->min_percentage && $percentage <= $grade->max_percentage) {
                return $grade->name;
            }
        }
        return null;
    }

    private function divisionFor(float $percentage, string $status): ?string
    {
        if (in_array($status, ['absent'], true)) {
            return null;
        }
        if ($status === 'fail') {
            return 'Fail';
        }
        return match (true) {
            $percentage >= 60 => 'First',
            $percentage >= 45 => 'Second',
            $percentage >= 33 => 'Third',
            default           => 'Fail',
        };
    }
}

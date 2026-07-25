<?php

namespace Tests\Feature\Exam;

use App\Models\Exam;
use App\Models\ExamMark;
use App\Models\ExamMarkDistribution;
use App\Models\ExamResult;
use App\Models\ExamType;
use App\Models\Grade;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Services\ResultComputationService;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Phase 2 — deep edge-case coverage for the result snapshot engine.
 *
 * Complements ResultComputationServiceTest (happy path) with the corners that
 * board-grade integrity actually hinges on: tie-aware ranking, absent handling
 * (partial + full), the compartment↔fail threshold, division/grade boundaries,
 * non-locked in-place recompute (no spurious versions), and unpublished compute.
 */
class ResultComputationDeepTest extends TimetableTestCase
{
    private ResultComputationService $svc;
    private ExamType $type;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = app(ResultComputationService::class);
        foreach ([['A', 80, 100], ['B', 60, 79.99], ['C', 33, 59.99], ['F', 0, 32.99]] as [$n, $min, $max]) {
            Grade::firstOrCreate(
                ['school_id' => $this->school->id, 'name' => $n],
                ['min_percentage' => $min, 'max_percentage' => $max]
            );
        }
        $this->type = ExamType::create(['school_id' => $this->school->id, 'name' => 'Theory', 'abbreviation' => 'TH']);
    }

    private function makeExam(): Exam
    {
        return Exam::create([
            'school_id' => $this->school->id, 'academic_session_id' => $this->sessionId,
            'name' => 'Exam ' . uniqid(), 'start_date' => now()->toDateString(), 'end_date' => now()->addDay()->toDateString(),
        ]);
    }

    private function distribution(Exam $exam, SchoolClass $class, Subject $subject, int $max = 100, int $pass = 33): ExamMarkDistribution
    {
        return ExamMarkDistribution::create([
            'school_id' => $this->school->id, 'exam_id' => $exam->id, 'school_class_id' => $class->id,
            'subject_id' => $subject->id, 'exam_type_id' => $this->type->id, 'max_marks' => $max, 'passing_marks' => $pass,
        ]);
    }

    private function mark(ExamMarkDistribution $dist, Student $student, ?float $obtained, string $status = 'present'): void
    {
        ExamMark::create([
            'school_id' => $this->school->id, 'exam_mark_distribution_id' => $dist->id, 'student_id' => $student->id,
            'marks_obtained' => $status === 'absent' ? null : $obtained, 'attendance_status' => $status,
        ]);
    }

    private function current(Exam $exam, Student $s): ?ExamResult
    {
        return ExamResult::where('exam_id', $exam->id)->where('student_id', $s->id)->current()->first();
    }

    /** Tied top scorers share rank 1; the next student is rank 3 (1,1,3 — not 1,1,2). */
    public function test_ranking_is_tie_aware(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $maths = $this->makeSubject($class, 'Maths');
        $exam = $this->makeExam();
        $d = $this->distribution($exam, $class, $maths);

        $a = $this->makeStudent($section); $this->mark($d, $a, 90);
        $b = $this->makeStudent($section); $this->mark($d, $b, 90); // tie with A
        $c = $this->makeStudent($section); $this->mark($d, $c, 50);

        $this->svc->compute($exam, $class->id, $section->id, publish: true);

        $this->assertSame(1, $this->current($exam, $a)->rank_total);
        $this->assertSame(1, $this->current($exam, $b)->rank_total);
        $this->assertSame(3, $this->current($exam, $c)->rank_total, 'After a 2-way tie at rank 1 the next rank is 3');
    }

    /** An absent subject is excluded from totals; % is on attempted maxima only. */
    public function test_partial_absent_excludes_subject_from_totals(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $maths = $this->makeSubject($class, 'Maths');
        $sci   = $this->makeSubject($class, 'Science');
        $exam = $this->makeExam();
        $dM = $this->distribution($exam, $class, $maths);
        $dS = $this->distribution($exam, $class, $sci);

        $student = $this->makeStudent($section);
        $this->mark($dM, $student, 80);            // present
        $this->mark($dS, $student, null, 'absent'); // absent

        $this->svc->compute($exam, $class->id, $section->id, publish: true);
        $r = $this->current($exam, $student);

        $this->assertEquals(80, (float) $r->total_obtained);
        $this->assertEquals(100, (float) $r->total_max, 'Absent subject max is excluded');
        $this->assertEquals(80.0, (float) $r->percentage);

        $sci = collect($r->subjects_json)->firstWhere('subject', 'Science');
        $this->assertTrue((bool) $sci['absent']);
    }

    /** A student absent in EVERY subject is status=absent, no division, unranked. */
    public function test_fully_absent_student_is_absent_and_unranked(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $maths = $this->makeSubject($class, 'Maths');
        $exam = $this->makeExam();
        $d = $this->distribution($exam, $class, $maths);

        $present = $this->makeStudent($section); $this->mark($d, $present, 70);
        $absent  = $this->makeStudent($section); $this->mark($d, $absent, null, 'absent');

        $this->svc->compute($exam, $class->id, $section->id, publish: true);

        $r = $this->current($exam, $absent);
        $this->assertSame('absent', $r->result_status);
        $this->assertNull($r->division);
        $this->assertNull($r->rank_total, 'Absent students are not ranked');
        $this->assertNull($r->rank_weighted);

        // The present student is still the (only) ranked one at rank 1.
        $this->assertSame(1, $this->current($exam, $present)->rank_total);
    }

    /** ≤2 failed subjects → compartment; >2 → outright fail. */
    public function test_compartment_threshold_vs_fail(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subs = collect(['S1', 'S2', 'S3', 'S4'])->map(fn ($n) => $this->makeSubject($class, $n));
        $exam = $this->makeExam();
        $dists = $subs->map(fn ($s) => $this->distribution($exam, $class, $s));

        // Compartment: fails exactly 2 subjects.
        $comp = $this->makeStudent($section);
        $this->mark($dists[0], $comp, 10); // fail
        $this->mark($dists[1], $comp, 10); // fail
        $this->mark($dists[2], $comp, 50);
        $this->mark($dists[3], $comp, 50);

        // Fail: fails 3 subjects.
        $fail = $this->makeStudent($section);
        $this->mark($dists[0], $fail, 10); // fail
        $this->mark($dists[1], $fail, 10); // fail
        $this->mark($dists[2], $fail, 10); // fail
        $this->mark($dists[3], $fail, 50);

        $this->svc->compute($exam, $class->id, $section->id, publish: true);

        $this->assertSame('compartment', $this->current($exam, $comp)->result_status);
        $this->assertSame('fail', $this->current($exam, $fail)->result_status);
    }

    /** Division bands: ≥60 First, ≥45 Second, ≥33 Third (status pass throughout). */
    public function test_division_boundaries(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Solo');
        $exam = $this->makeExam();
        // passing_marks 0 so any mark is a pass — isolates the division banding.
        $d = $this->distribution($exam, $class, $subject, max: 100, pass: 0);

        $first  = $this->makeStudent($section); $this->mark($d, $first, 60);  // 60% → First
        $second = $this->makeStudent($section); $this->mark($d, $second, 45); // 45% → Second
        $third  = $this->makeStudent($section); $this->mark($d, $third, 33);  // 33% → Third

        $this->svc->compute($exam, $class->id, $section->id, publish: true);

        $this->assertSame('First', $this->current($exam, $first)->division);
        $this->assertSame('Second', $this->current($exam, $second)->division);
        $this->assertSame('Third', $this->current($exam, $third)->division);
    }

    /** Recompute on an UNLOCKED snapshot updates in place — no new version row. */
    public function test_unlocked_recompute_updates_in_place(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $exam = $this->makeExam();
        $d = $this->distribution($exam, $class, $subject);
        $student = $this->makeStudent($section);
        $this->mark($d, $student, 40);

        $this->svc->compute($exam, $class->id, $section->id, publish: true); // not locked
        $this->assertEquals(40, (float) $this->current($exam, $student)->total_obtained);

        ExamMark::where('exam_mark_distribution_id', $d->id)->where('student_id', $student->id)
            ->update(['marks_obtained' => 95]);
        $this->svc->compute($exam, $class->id, $section->id, publish: true);

        $r = $this->current($exam, $student);
        $this->assertSame(1, $r->version, 'Unlocked recompute must not bump the version');
        $this->assertEquals(95, (float) $r->total_obtained);
        $this->assertSame(1, ExamResult::where('exam_id', $exam->id)->where('student_id', $student->id)->count(),
            'Only one snapshot row should exist when unlocked');
    }

    /** compute() without publish freezes the snapshot but leaves published=false. */
    public function test_compute_without_publish_is_unpublished(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Maths');
        $exam = $this->makeExam();
        $d = $this->distribution($exam, $class, $subject);
        $student = $this->makeStudent($section);
        $this->mark($d, $student, 70);

        $this->svc->compute($exam, $class->id, $section->id); // publish defaults false

        $r = $this->current($exam, $student);
        $this->assertNotNull($r);
        $this->assertFalse((bool) $r->published);
    }

    /** A grade is assigned at the exact lower boundary of its band. */
    public function test_grade_at_exact_band_boundary(): void
    {
        $class = $this->makeClass();
        $section = $this->makeSection($class);
        $subject = $this->makeSubject($class, 'Solo');
        $exam = $this->makeExam();
        $d = $this->distribution($exam, $class, $subject, max: 100, pass: 0);
        $student = $this->makeStudent($section);
        $this->mark($d, $student, 80); // exactly 80% → grade A (80–100)

        $this->svc->compute($exam, $class->id, $section->id, publish: true);
        $this->assertSame('A', $this->current($exam, $student)->overall_grade);
    }
}

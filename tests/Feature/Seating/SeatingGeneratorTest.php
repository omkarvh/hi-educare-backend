<?php

namespace Tests\Feature\Seating;

use App\Apps\Tools\SeatingPlanner\Models\ExamHall;
use App\Apps\Tools\SeatingPlanner\Models\SeatingPlan;
use App\Apps\Tools\SeatingPlanner\Services\SeatingGeneratorService;
use App\Models\Exam;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use RuntimeException;
use Tests\Feature\Timetable\TimetableTestCase;

/**
 * Core guarantees of the Seating Arrangement Generator: every student gets a
 * unique seat, capacity is enforced, interleaving separates classes, and a
 * finalized plan cannot be regenerated.
 *
 * Reuses the Timetable scaffolding (dev MySQL, rolled-back transaction).
 */
class SeatingGeneratorTest extends TimetableTestCase
{
    private function makeExam(): Exam
    {
        return Exam::create([
            'school_id'           => $this->school->id,
            'academic_session_id' => $this->sessionId,
            'name'                => 'Seating Exam ' . uniqid(),
            'start_date'          => now()->toDateString(),
            'end_date'            => now()->addDays(5)->toDateString(),
            'status'              => 'active',
        ]);
    }

    private function makeHall(int $rows, int $cols, int $spp = 1): ExamHall
    {
        return ExamHall::create([
            'school_id'          => $this->school->id,
            'name'               => 'Hall ' . uniqid(),
            'rows'               => $rows,
            'columns'            => $cols,
            'seats_per_position' => $spp,
            'capacity'           => $rows * $cols * $spp,
            'is_active'          => true,
        ]);
    }

    private function makePlan(Exam $exam, array $scope, ExamHall $hall, string $strategy = 'interleaved'): SeatingPlan
    {
        $plan = SeatingPlan::create([
            'school_id'           => $this->school->id,
            'exam_id'             => $exam->id,
            'academic_session_id' => $this->sessionId,
            'name'                => 'Plan ' . uniqid(),
            'strategy'            => $strategy,
            'fill_order'          => 'column',
            'seat_gap'            => 0,
            'scope_json'          => $scope,
            'status'              => 'draft',
        ]);
        $plan->planHalls()->create(['hall_id' => $hall->id, 'sort_order' => 0]);

        return $plan;
    }

    /** Build a class with N active students in the working session. */
    private function classWithStudents(int $count): array
    {
        $class   = $this->makeClass();
        $section = $this->makeSection($class);
        for ($i = 0; $i < $count; $i++) {
            $this->makeStudent($section);
        }
        return [$class, $section];
    }

    public function test_every_student_gets_one_unique_seat(): void
    {
        [$class] = $this->classWithStudents(6);
        $exam = $this->makeExam();
        $hall = $this->makeHall(4, 3); // 12 seats
        $plan = $this->makePlan($exam, [['class_id' => $class->id, 'section_id' => null]], $hall);

        $stats = app(SeatingGeneratorService::class)->generate($plan);

        $this->assertSame(6, $stats['students']);

        $allocs = $plan->allocations()->get();
        $this->assertCount(6, $allocs, 'all students seated');
        $this->assertCount(6, $allocs->pluck('seat_label')->unique(), 'no two students share a seat');
        $this->assertCount(6, $allocs->pluck('student_id')->unique(), 'no student seated twice');
        $this->assertTrue($allocs->every(fn ($a) => ! empty($a->student_name_snapshot)), 'snapshots captured');
    }

    public function test_capacity_guard_blocks_overflow(): void
    {
        [$class] = $this->classWithStudents(8);
        $exam = $this->makeExam();
        $hall = $this->makeHall(2, 2); // only 4 seats
        $plan = $this->makePlan($exam, [['class_id' => $class->id, 'section_id' => null]], $hall);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Not enough seats');

        app(SeatingGeneratorService::class)->generate($plan);
    }

    public function test_interleaving_separates_two_classes_vertically(): void
    {
        [$classA] = $this->classWithStudents(4);
        [$classB] = $this->classWithStudents(4);
        $exam = $this->makeExam();
        $hall = $this->makeHall(4, 2); // 8 seats, column-major

        $plan = $this->makePlan($exam, [
            ['class_id' => $classA->id, 'section_id' => null],
            ['class_id' => $classB->id, 'section_id' => null],
        ], $hall);

        app(SeatingGeneratorService::class)->generate($plan);

        // No two vertically-adjacent seats in a column share a class.
        $adjacentSameClass = 0;
        foreach ($plan->allocations()->get()->groupBy('column_no') as $col) {
            $ordered = $col->sortBy('row_no')->values();
            for ($i = 1; $i < $ordered->count(); $i++) {
                if ($ordered[$i]->class_id_snapshot === $ordered[$i - 1]->class_id_snapshot) {
                    $adjacentSameClass++;
                }
            }
        }

        $this->assertSame(0, $adjacentSameClass, 'interleaving keeps classes apart with even groups');
    }

    public function test_finalized_plan_cannot_be_regenerated(): void
    {
        [$class] = $this->classWithStudents(4);
        $exam = $this->makeExam();
        $hall = $this->makeHall(4, 2);
        $plan = $this->makePlan($exam, [['class_id' => $class->id, 'section_id' => null]], $hall);

        app(SeatingGeneratorService::class)->generate($plan);

        $plan->update(['status' => 'finalized', 'finalized_at' => now()]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('finalized');

        app(SeatingGeneratorService::class)->generate($plan->fresh());
    }

    public function test_generate_without_matching_students_fails_cleanly(): void
    {
        $class = $this->makeClass(); // no students enrolled
        $exam  = $this->makeExam();
        $hall  = $this->makeHall(4, 2);
        $plan  = $this->makePlan($exam, [['class_id' => $class->id, 'section_id' => null]], $hall);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No students');

        app(SeatingGeneratorService::class)->generate($plan);
    }
}

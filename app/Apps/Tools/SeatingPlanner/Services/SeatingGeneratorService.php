<?php

declare(strict_types=1);

namespace App\Apps\Tools\SeatingPlanner\Services;

use App\Apps\Tools\SeatingPlanner\Models\ExamHall;
use App\Apps\Tools\SeatingPlanner\Models\SeatingAllocation;
use App\Apps\Tools\SeatingPlanner\Models\SeatingPlan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * SeatingGeneratorService — the assignment engine.
 *
 * Turns a plan's student pool into concrete seat allocations across the plan's
 * halls, using the chosen strategy. Regeneration replaces all allocations and
 * is blocked once a plan is finalized.
 */
class SeatingGeneratorService
{
    public function __construct(private readonly StudentPoolResolver $pool)
    {
    }

    /**
     * Generate (or regenerate) the seating for a plan.
     *
     * @return array{students: int, seats: int, halls: int}
     */
    public function generate(SeatingPlan $plan): array
    {
        if ($plan->isFinalized()) {
            throw new RuntimeException('This plan is finalized. Unlock it before regenerating.');
        }

        $plan->loadMissing(['halls', 'exam']);

        if (! $plan->exam) {
            throw new RuntimeException('This plan’s exam no longer exists. Recreate the plan.');
        }
        if ($plan->halls->isEmpty()) {
            throw new RuntimeException('This plan has no halls. Add at least one hall before generating.');
        }

        $groups   = $this->pool->groupedByClass($plan->exam, $plan->scope_json ?? []);
        $students = $this->orderStudents($groups, $plan->strategy);

        $seats = $this->buildSeats($plan);

        $need = count($students);
        $have = count($seats);

        if ($need === 0) {
            throw new RuntimeException('No students match this plan’s classes for the exam session.');
        }
        if ($need > $have) {
            throw new RuntimeException("Not enough seats: {$need} students but only {$have} usable seats. Add halls or reduce the gap.");
        }

        DB::transaction(function () use ($plan, $students, $seats) {
            $plan->allocations()->delete();

            $rows = [];
            foreach ($students as $i => $student) {
                $seat    = $seats[$i];
                $session = $student->sessions->first();

                $rows[] = [
                    'plan_id'               => $plan->id,
                    'hall_id'               => $seat['hall_id'],
                    'student_id'            => $student->id,
                    'class_id_snapshot'     => $session?->school_class_id,
                    'section_id_snapshot'   => $session?->section_id,
                    'roll_no_snapshot'      => $student->roll_no,
                    'student_name_snapshot' => $student->full_name,
                    'admission_no_snapshot' => $student->admission_no,
                    'row_no'                => $seat['row_no'],
                    'column_no'             => $seat['column_no'],
                    'position_no'           => $seat['position_no'],
                    'seat_no'               => $seat['seat_no'],
                    'seat_label'            => $seat['seat_label'],
                    'is_locked'             => false,
                    'created_at'            => now(),
                    'updated_at'            => now(),
                ];
            }

            SeatingAllocation::insert($rows);
            $plan->update(['total_students' => count($students)]);
        });

        return ['students' => $need, 'seats' => $have, 'halls' => $plan->halls->count()];
    }

    /**
     * Order the pool into the sequence that gets poured into the seats.
     *
     * - sequential: class by class, roll order within each.
     * - interleaved / snake: round-robin across classes so neighbours differ.
     *
     * @param Collection<int, Collection> $groups  keyed by class id
     * @return array<int, \App\Models\Student>
     */
    private function orderStudents(Collection $groups, string $strategy): array
    {
        $groups = $groups->sortKeys();

        if ($strategy === 'sequential') {
            return $groups->flatMap(fn ($g) => $g->values())->all();
        }

        // Round-robin: one student from each class queue per pass.
        $queues  = $groups->map(fn ($g) => $g->values()->all())->values()->all();
        $ordered = [];

        while (true) {
            $placedAny = false;
            foreach ($queues as $i => $q) {
                if (! empty($queues[$i])) {
                    $ordered[]   = array_shift($queues[$i]);
                    $placedAny   = true;
                }
            }
            if (! $placedAny) {
                break;
            }
        }

        return $ordered;
    }

    /**
     * Flatten every usable seat across the plan's halls, in fill order,
     * applying the configured gap.
     *
     * @return array<int, array<string, int|string>>
     */
    private function buildSeats(SeatingPlan $plan): array
    {
        $snake = $plan->strategy === 'snake';
        $seats = [];

        foreach ($plan->halls as $hall) {
            foreach ($this->buildHallSeats($hall, $plan->fill_order, $snake) as $seat) {
                $seats[] = $seat;
            }
        }

        $gap = (int) $plan->seat_gap;
        if ($gap > 0) {
            $step  = $gap + 1;
            $seats = array_values(array_filter(
                $seats,
                fn ($seat, $i) => $i % $step === 0,
                ARRAY_FILTER_USE_BOTH
            ));
        }

        return $seats;
    }

    /**
     * Seats for one hall in traversal order. Snake reverses every other line.
     *
     * @return array<int, array<string, int|string>>
     */
    private function buildHallSeats(ExamHall $hall, string $fillOrder, bool $snake): array
    {
        $rows = max(1, (int) $hall->rows);
        $cols = max(1, (int) $hall->columns);
        $spp  = max(1, (int) $hall->seats_per_position);

        $seats  = [];
        $seatNo = 0;

        $emit = function (int $row, int $col) use (&$seats, &$seatNo, $spp, $hall) {
            for ($pos = 1; $pos <= $spp; $pos++) {
                $seatNo++;
                $seats[] = [
                    'hall_id'     => $hall->id,
                    'row_no'      => $row,
                    'column_no'   => $col,
                    'position_no' => $pos,
                    'seat_no'     => $seatNo,
                    'seat_label'  => $spp > 1 ? "{$row}-{$col}.{$pos}" : "{$row}-{$col}",
                ];
            }
        };

        if ($fillOrder === 'row') {
            for ($row = 1; $row <= $rows; $row++) {
                $line = range(1, $cols);
                if ($snake && $row % 2 === 0) {
                    $line = array_reverse($line);
                }
                foreach ($line as $col) {
                    $emit($row, $col);
                }
            }
        } else { // column-major (default)
            for ($col = 1; $col <= $cols; $col++) {
                $line = range(1, $rows);
                if ($snake && $col % 2 === 0) {
                    $line = array_reverse($line);
                }
                foreach ($line as $row) {
                    $emit($row, $col);
                }
            }
        }

        return $seats;
    }
}

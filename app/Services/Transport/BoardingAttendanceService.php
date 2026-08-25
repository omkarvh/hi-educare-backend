<?php

namespace App\Services\Transport;

use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\TripStudentEvent;
use App\Models\VehicleTrip;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Turn what the driver recorded on the bus into class attendance.
 *
 * The use case is narrow and worth stating plainly: a teacher did not take
 * attendance that day, and the school would rather have the bus's evidence than
 * a blank register.
 *
 * ── The one rule everything else follows from ────────────────────────────────
 *
 * **A bus manifest is not a class register.** On a representative school only
 * about one student in eight is assigned to transport at all; the rest walk,
 * cycle or come by car and can never appear in this data. So this service is
 * strictly ADDITIVE:
 *
 *   - it writes Present for students the driver recorded as boarded;
 *   - it writes nothing at all for anybody else — no Absent, ever.
 *
 * Marking non-boarders absent would be catastrophic and quiet: it would mark
 * the large majority of the school absent on a day nobody was checking, which
 * is precisely the day this feature gets used.
 *
 * ── And the second rule ─────────────────────────────────────────────────────
 *
 * A row a human already wrote is never touched. `student_attendances` is unique
 * on (student_id, attendance_date), and an existing row means a teacher — or
 * the biometric/QR path — already answered the question. The bus does not get
 * to overrule them, so an existing row is skipped and counted, not overwritten.
 *
 * Together those two rules make this operation idempotent and safe to re-run:
 * the second pass finds every row already present and does nothing.
 */
class BoardingAttendanceService
{
    /** Written to `student_attendances.method`, alongside 'manual' and 'biometric'. */
    public const METHOD = 'transport';

    /**
     * Boarding statuses that count as evidence the child was actually there.
     *
     * `dropped` and `dropped_elsewhere` count too: a child on the afternoon run
     * was at school that day, which is the question attendance asks. `absent`
     * and `no_show` are deliberately NOT here — see the class docblock; a child
     * who missed the bus may well have been dropped off by car.
     */
    public const PRESENT_STATUSES = [
        TripStudentEvent::STATUS_PICKED,
        TripStudentEvent::STATUS_DROPPED,
        TripStudentEvent::STATUS_DROPPED_ELSEWHERE,
    ];

    /**
     * What a conversion would do, without doing it.
     *
     * The register page calls this to render the confirm dialog, so the count
     * an admin is shown is produced by the same code that does the work rather
     * than by a second query that can drift from it.
     *
     * @return array{date: string, candidates: int, would_mark: array<int, Student>, already_marked: int, no_class: int}
     */
    public function preview(Carbon $date): array
    {
        return $this->resolve($date);
    }

    /**
     * Write the Present marks.
     *
     * @return array{marked: int, already_marked: int, no_class: int, candidates: int}
     */
    public function apply(Carbon $date, ?int $userId = null): array
    {
        $plan = $this->resolve($date);

        if ($plan['would_mark']->isEmpty()) {
            return $this->summarise($plan, 0);
        }

        $marked = 0;

        DB::transaction(function () use ($plan, $date, $userId, &$marked) {
            foreach ($plan['would_mark'] as $student) {
                // firstOrCreate, not updateOrCreate: the unique index on
                // (student_id, attendance_date) is the real guard, and this
                // makes the "never overwrite" rule structural rather than a
                // condition someone can later delete by accident.
                $row = StudentAttendance::firstOrCreate(
                    [
                        'student_id' => $student->id,
                        'attendance_date' => $date->toDateString(),
                    ],
                    [
                        'school_id' => $student->school_id,
                        'school_class_id' => $student->currentClassId(),
                        'section_id' => $student->currentSectionId(),
                        'status' => 'Present',
                        'method' => self::METHOD,
                        'remarks' => 'From bus boarding'
                            . ($userId ? " (applied by user #{$userId})" : ''),
                    ]
                );

                if ($row->wasRecentlyCreated) {
                    $marked++;
                }
            }
        });

        return $this->summarise($plan, $marked);
    }

    /**
     * Work out who boarded, and which of them can actually be marked.
     *
     * @return array{date: string, candidates: int, would_mark: \Illuminate\Support\Collection<int, Student>, already_marked: int, no_class: int}
     */
    protected function resolve(Carbon $date): array
    {
        // Students recorded as boarding ANY trip on this date. Deliberately not
        // restricted to pickup runs: presence is presence, and a school whose
        // morning driver forgets to mark but whose afternoon driver does should
        // still get the evidence.
        $studentIds = TripStudentEvent::query()
            ->whereIn('status', self::PRESENT_STATUSES)
            ->whereIn(
                'vehicle_trip_id',
                VehicleTrip::query()->forDate($date->toDateString())->select('id')
            )
            ->distinct()
            ->pluck('student_id');

        if ($studentIds->isEmpty()) {
            return [
                'date' => $date->toDateString(),
                'candidates' => 0,
                'would_mark' => collect(),
                'already_marked' => 0,
                'no_class' => 0,
            ];
        }

        // whereNotExited(), because a student the school has already exited must
        // not reappear in a register through a stale boarding record — see the
        // exit-visibility rule the rest of the reporting layer follows.
        $students = Student::query()
            ->whereIn('students.id', $studentIds)
            ->whereNotExited()
            ->get();

        $alreadyMarked = StudentAttendance::query()
            ->whereIn('student_id', $students->pluck('id'))
            ->whereDate('attendance_date', $date->toDateString())
            ->pluck('student_id')
            ->flip();

        $noClass = 0;
        $toMark = collect();

        foreach ($students as $student) {
            if ($alreadyMarked->has($student->id)) {
                continue;
            }

            // A student with no current enrolment has no class to be present
            // in. Counted and reported rather than written with nulls, which
            // would produce a row no class register can ever show.
            if ($student->currentClassId() === null) {
                $noClass++;
                continue;
            }

            $toMark->push($student);
        }

        return [
            'date' => $date->toDateString(),
            'candidates' => $studentIds->count(),
            'would_mark' => $toMark,
            'already_marked' => $alreadyMarked->count(),
            'no_class' => $noClass,
        ];
    }

    /** @return array{marked: int, already_marked: int, no_class: int, candidates: int} */
    protected function summarise(array $plan, int $marked): array
    {
        return [
            'marked' => $marked,
            'already_marked' => $plan['already_marked'],
            'no_class' => $plan['no_class'],
            'candidates' => $plan['candidates'],
        ];
    }
}

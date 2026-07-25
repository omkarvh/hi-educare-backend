<?php

namespace Database\Seeders;

use App\Models\Exam;
use App\Models\ExamSchedule;
use App\Models\School;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Demo "upcoming exams" for the dashboard "Upcoming Exams" widget.
 *
 * Builds a small future exam datesheet (exam_schedules with exam_date >= today)
 * per school so the widget has something to show. It REUSES real rows — the
 * school's most recent Exam and valid (class, subject) pairs from the
 * class_subject pivot — so every FK is satisfied and nothing fragile is invented.
 *
 * Idempotent: its rows are marked by a 'Demo Hall …' room_number and cleared
 * before re-inserting. school_id is set explicitly (console has no auth user).
 *
 * Run (all schools):   php artisan db:seed --class=UpcomingExamsDemoSeeder
 * Target one school:   UPCOMING_EXAMS_DEMO_SCHOOL=1 php artisan db:seed --class=UpcomingExamsDemoSeeder
 */
class UpcomingExamsDemoSeeder extends Seeder
{
    /** Marker prefix for room_number so re-runs are self-cleaning. */
    private const ROOM_PREFIX = 'Demo Hall';

    /** How many papers to schedule per school. */
    private const PAPER_COUNT = 14;

    /** Two morning slots so 2 papers can share an exam day. */
    private const SLOTS = [
        ['09:00:00', '11:00:00'],
        ['11:30:00', '13:30:00'],
    ];

    public function run(): void
    {
        $only = env('UPCOMING_EXAMS_DEMO_SCHOOL');

        $schools = School::query()
            ->when($only, fn ($q) => $q->where('id', $only))
            ->get(['id', 'name']);

        if ($schools->isEmpty()) {
            $this->command?->error('UpcomingExamsDemoSeeder: no schools found'
                . ($only ? " for id #{$only}." : '.'));
            return;
        }

        $today = Carbon::today();
        $total = 0;

        foreach ($schools as $school) {
            // Reuse the school's most recent exam as the container.
            $exam = Exam::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->orderByDesc('start_date')
                ->first(['id', 'name']);

            if (!$exam) {
                $this->command?->warn("  {$school->name}: no exam found — skipped.");
                continue;
            }

            // Valid (class, subject) pairs for this school, senior classes first.
            $pairs = DB::table('class_subject')
                ->join('school_classes', 'school_classes.id', '=', 'class_subject.school_class_id')
                ->where('school_classes.school_id', $school->id)
                ->orderByDesc('class_subject.school_class_id')
                ->limit(self::PAPER_COUNT)
                ->get(['class_subject.school_class_id', 'class_subject.subject_id']);

            if ($pairs->isEmpty()) {
                $this->command?->warn("  {$school->name}: no class/subject pairs — skipped.");
                continue;
            }

            // Clear this seeder's previous rows for the school.
            ExamSchedule::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->where('room_number', 'like', self::ROOM_PREFIX . '%')
                ->delete();

            foreach ($pairs as $i => $pair) {
                // 2 papers per exam day, starting the day after tomorrow.
                $examDate = $today->copy()->addDays(2 + intdiv($i, 2));
                [$start, $end] = self::SLOTS[$i % count(self::SLOTS)];

                ExamSchedule::create([
                    'school_id'       => $school->id,
                    'exam_id'         => $exam->id,
                    'school_class_id' => $pair->school_class_id,
                    'subject_id'      => $pair->subject_id,
                    'exam_date'       => $examDate,
                    'start_time'      => $start,
                    'end_time'        => $end,
                    'room_number'     => self::ROOM_PREFIX . ' ' . ($i + 1),
                ]);
                $total++;
            }
        }

        $this->command?->info("UpcomingExamsDemoSeeder: seeded {$total} exam papers across {$schools->count()} school(s).");
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P2 backfill — give every existing paper the structure the new engine expects,
 * so there is exactly ONE code path rather than "sectioned papers" and "old
 * papers" forever diverging.
 *
 *  1. Each exam gets one implicit "Section 1" holding all of its questions.
 *  2. Each exam gets one schedule mirroring its own start_time/end_time, with
 *     one target built from its school_class_id/section_id.
 *  3. Existing attempts are linked to that schedule.
 *
 * Idempotent: every step only touches rows that do not already have the thing
 * it creates, so a re-run is a no-op and a partial failure can be resumed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('online_exam_sections') || !Schema::hasTable('online_exams')) {
            return;
        }

        $this->backfillSections();
        $this->backfillSchedules();
        $this->linkAttempts();
    }

    private function backfillSections(): void
    {
        $exams = DB::table('online_exams')
            ->leftJoin('online_exam_sections', 'online_exam_sections.online_exam_id', '=', 'online_exams.id')
            ->whereNull('online_exam_sections.id')
            ->select('online_exams.id', 'online_exams.school_id')
            ->get();

        foreach ($exams as $exam) {
            $sectionId = DB::table('online_exam_sections')->insertGetId([
                'school_id'      => $exam->school_id,
                'online_exam_id' => $exam->id,
                'name'           => 'Section 1',
                'position'       => 1,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            DB::table('online_exam_questions')
                ->where('online_exam_id', $exam->id)
                ->whereNull('online_exam_section_id')
                ->update(['online_exam_section_id' => $sectionId]);
        }

        // Catch questions on an exam that already had a section row (e.g. a
        // partially-completed earlier run of this migration).
        DB::statement('
            UPDATE online_exam_questions oeq
            INNER JOIN (
                SELECT online_exam_id, MIN(id) AS section_id
                FROM online_exam_sections
                GROUP BY online_exam_id
            ) s ON s.online_exam_id = oeq.online_exam_id
            SET oeq.online_exam_section_id = s.section_id
            WHERE oeq.online_exam_section_id IS NULL
        ');
    }

    private function backfillSchedules(): void
    {
        $exams = DB::table('online_exams')
            ->leftJoin('online_exam_schedules', 'online_exam_schedules.online_exam_id', '=', 'online_exams.id')
            ->whereNull('online_exam_schedules.id')
            ->select(
                'online_exams.id',
                'online_exams.school_id',
                'online_exams.school_class_id',
                'online_exams.section_id',
                'online_exams.start_time',
                'online_exams.end_time',
                'online_exams.duration_minutes'
            )
            ->get();

        foreach ($exams as $exam) {
            $scheduleId = DB::table('online_exam_schedules')->insertGetId([
                'school_id'        => $exam->school_id,
                'online_exam_id'   => $exam->id,
                'title'            => 'Original schedule',
                'starts_at'        => $exam->start_time,
                'ends_at'          => $exam->end_time,
                'duration_minutes' => $exam->duration_minutes,
                'is_active'        => 1,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            if ($exam->school_class_id) {
                DB::table('online_exam_schedule_targets')->insert([
                    'school_id'              => $exam->school_id,
                    'online_exam_schedule_id' => $scheduleId,
                    'school_class_id'        => $exam->school_class_id,
                    'section_id'             => $exam->section_id,
                    'created_at'             => now(),
                    'updated_at'             => now(),
                ]);
            }
        }
    }

    private function linkAttempts(): void
    {
        if (!Schema::hasColumn('online_exam_attempts', 'online_exam_schedule_id')) {
            return;
        }

        // Every historical attempt belongs to its exam's original schedule.
        DB::statement('
            UPDATE online_exam_attempts a
            INNER JOIN (
                SELECT online_exam_id, MIN(id) AS schedule_id
                FROM online_exam_schedules
                GROUP BY online_exam_id
            ) s ON s.online_exam_id = a.online_exam_id
            SET a.online_exam_schedule_id = s.schedule_id
            WHERE a.online_exam_schedule_id IS NULL
        ');
    }

    public function down(): void
    {
        // Only the derived rows are removed; nothing on online_exams was
        // modified, so this loses nothing.
        if (Schema::hasTable('online_exam_attempts')
            && Schema::hasColumn('online_exam_attempts', 'online_exam_schedule_id')) {
            DB::table('online_exam_attempts')->update(['online_exam_schedule_id' => null]);
        }

        if (Schema::hasTable('online_exam_questions')
            && Schema::hasColumn('online_exam_questions', 'online_exam_section_id')) {
            DB::table('online_exam_questions')->update(['online_exam_section_id' => null]);
        }

        if (Schema::hasTable('online_exam_schedule_targets')) {
            DB::table('online_exam_schedule_targets')->delete();
        }

        if (Schema::hasTable('online_exam_schedules')) {
            DB::table('online_exam_schedules')->delete();
        }

        if (Schema::hasTable('online_exam_sections')) {
            DB::table('online_exam_sections')->delete();
        }
    }
};

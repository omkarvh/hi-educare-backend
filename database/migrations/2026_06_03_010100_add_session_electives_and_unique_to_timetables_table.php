<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Timetable enhancement — Phase 1 (foundation).
 *
 * Adds academic-session scoping and elective support to timetable entries, and
 * relaxes the unique key so a single period can hold parallel elective subjects
 * (one row per subject) while still preventing the same subject twice.
 * See docs/timetable-enhancement-plan.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('timetables', function (Blueprint $table) {
            if (!Schema::hasColumn('timetables', 'academic_session_id')) {
                $table->foreignId('academic_session_id')->nullable()->after('section_id')
                    ->constrained('academic_sessions')->nullOnDelete();
            }
            if (!Schema::hasColumn('timetables', 'elective_group_name')) {
                $table->string('elective_group_name')->nullable()->after('subject_id');
            }
            if (!Schema::hasColumn('timetables', 'notes')) {
                $table->string('notes')->nullable()->after('room_number');
            }
        });

        // Backfill academic_session_id with each school's current session.
        foreach (DB::table('academic_sessions')->where('is_current', true)->get(['id', 'school_id']) as $session) {
            DB::table('timetables')
                ->where('school_id', $session->school_id)
                ->whereNull('academic_session_id')
                ->update(['academic_session_id' => $session->id]);
        }

        // Swap the unique constraint: the old key allowed only one subject per
        // (section, day, slot); the new key is session-aware and allows parallel
        // electives while blocking a duplicate subject in the same slot.
        Schema::table('timetables', function (Blueprint $table) {
            try {
                $table->dropUnique(['section_id', 'day_of_week', 'time_slot_id']);
            } catch (\Throwable $e) {
                // Constraint may already be absent (fresh/altered schema) — safe to ignore.
            }
            $table->unique(
                ['section_id', 'academic_session_id', 'day_of_week', 'time_slot_id', 'subject_id'],
                'tt_sec_sess_day_slot_subj_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('timetables', function (Blueprint $table) {
            try {
                $table->dropUnique('tt_sec_sess_day_slot_subj_unique');
            } catch (\Throwable $e) {
                // ignore
            }
            $table->unique(['section_id', 'day_of_week', 'time_slot_id']);

            if (Schema::hasColumn('timetables', 'academic_session_id')) {
                $table->dropConstrainedForeignId('academic_session_id');
            }
            if (Schema::hasColumn('timetables', 'elective_group_name')) {
                $table->dropColumn('elective_group_name');
            }
            if (Schema::hasColumn('timetables', 'notes')) {
                $table->dropColumn('notes');
            }
        });
    }
};

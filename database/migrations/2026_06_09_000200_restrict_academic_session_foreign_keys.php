<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3A — deletion safety (L8).
 *
 * 16 tables reference academic_sessions; 9 with ON DELETE CASCADE (deleting a
 * session would silently WIPE its exams/marks/behavior/enrollment history) and
 * 7 with SET NULL (silently ORPHANs the records from their year). Neither is
 * acceptable for the temporal spine of the ERP.
 *
 * We switch them all to RESTRICT: a session that still has dependent academic
 * data simply cannot be hard-deleted. Normal "deletion" is the soft-delete added
 * in Phase 1 (the row survives, history intact); true physical purge is the job
 * of SchoolPurgeService, which disables FK checks, so this change does not affect
 * school termination.
 */
return new class extends Migration
{
    /**
     * Tables whose academic_session_id FK was ON DELETE CASCADE.
     */
    private array $cascade = [
        'exams', 'leave_allocations', 'student_behavior_records',
        'student_cocurricular_grades', 'student_competency_scores',
        'student_elective_subjects', 'student_report_remarks',
        'student_session', 'timetable_substitutions',
    ];

    /**
     * Tables whose academic_session_id FK was ON DELETE SET NULL.
     */
    private array $setNull = [
        'lesson_plans', 'osm_answer_sheets', 'osm_sessions',
        'ptm_meetings', 'ptm_remarks', 'timetables', 'time_slots',
    ];

    public function up(): void
    {
        $all = array_merge($this->cascade, $this->setNull);

        // Pass 1: drop every FK first, but only if it exists.
        foreach ($all as $t) {
            $this->dropAcademicSessionFkIfExists($t);
        }

        // Pass 2: re-add FKs with RESTRICT.
        // We temporarily disable foreign key checks so that MySQL bypasses 
        // validation of existing orphaned rows. This preserves pending setups.
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        foreach ($all as $t) {
            if (Schema::hasTable($t) && Schema::hasColumn($t, 'academic_session_id')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->foreign('academic_session_id')
                        ->references('id')->on('academic_sessions')
                        ->restrictOnDelete();
                });
            }
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    public function down(): void
    {
        $all = array_merge($this->cascade, $this->setNull);

        foreach ($all as $t) {
            $this->dropAcademicSessionFkIfExists($t);
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        foreach ($this->cascade as $t) {
            if (Schema::hasTable($t) && Schema::hasColumn($t, 'academic_session_id')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->foreign('academic_session_id')
                        ->references('id')->on('academic_sessions')
                        ->cascadeOnDelete();
                });
            }
        }

        foreach ($this->setNull as $t) {
            if (Schema::hasTable($t) && Schema::hasColumn($t, 'academic_session_id')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->foreign('academic_session_id')
                        ->references('id')->on('academic_sessions')
                        ->nullOnDelete();
                });
            }
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    /**
     * Safely drop the foreign key on academic_session_id if it exists.
     * This prevents QueryExceptions on production databases where the FK may be missing.
     */
    private function dropAcademicSessionFkIfExists(string $t): void
    {
        if (Schema::hasTable($t) && Schema::hasColumn($t, 'academic_session_id')) {
            $fks = Schema::getForeignKeys($t);
            foreach ($fks as $fk) {
                if (in_array('academic_session_id', $fk['columns'])) {
                    Schema::table($t, fn (Blueprint $table) => $table->dropForeign($fk['name']));
                    return; // Only drop the first matching one
                }
            }
        }
    }
};

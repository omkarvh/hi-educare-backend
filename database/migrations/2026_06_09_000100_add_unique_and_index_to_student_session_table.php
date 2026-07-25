<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2 — close the enrollment-integrity hole (L7).
 *
 * `student_session` is the enrollment backbone, yet it had no unique constraint
 * on (student_id, academic_session_id) — so a race in promotion/admission could
 * enroll one student twice in the same year, making `Student::currentSession`
 * (a hasOne) ambiguous and double-counting dashboards. Sibling tables
 * (competency/cocurricular/elective) already have this composite unique.
 *
 * We dedupe defensively first (keeping the active/most-recent row), then add the
 * unique constraint and a composite roster index.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->dedupe();

        Schema::table('student_session', function (Blueprint $table) {
            $table->unique(['student_id', 'academic_session_id'], 'student_session_unique');
            $table->index(['academic_session_id', 'school_class_id', 'section_id'], 'student_session_roster_idx');
        });
    }

    public function down(): void
    {
        Schema::table('student_session', function (Blueprint $table) {
            $table->dropUnique('student_session_unique');
            $table->dropIndex('student_session_roster_idx');
        });
    }

    /**
     * Collapse any duplicate (student_id, academic_session_id) rows down to one,
     * preferring an 'active' row, then the most recent id.
     */
    private function dedupe(): void
    {
        $groups = DB::table('student_session')
            ->select('student_id', 'academic_session_id', DB::raw('COUNT(*) as c'))
            ->groupBy('student_id', 'academic_session_id')
            ->having('c', '>', 1)
            ->get();

        foreach ($groups as $g) {
            $rows = DB::table('student_session')
                ->where('student_id', $g->student_id)
                ->where('academic_session_id', $g->academic_session_id)
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->orderByDesc('id')
                ->get();

            $deleteIds = $rows->slice(1)->pluck('id')->all();
            if ($deleteIds) {
                DB::table('student_session')->whereIn('id', $deleteIds)->delete();
            }
        }
    }
};

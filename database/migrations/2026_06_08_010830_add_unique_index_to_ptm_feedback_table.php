<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Before adding the unique constraint, remove any duplicate rows
     * that may have been created by the missing index.  Keep only the
     * most-recently-updated row for each (meeting, student, user) combo.
     */
    public function up(): void
    {
        // 1. Deduplicate: keep the row with the highest `id` per combo
        $duplicates = DB::table('ptm_feedback as pf1')
            ->join(
                DB::raw('(SELECT ptm_meeting_id, student_id, submitted_by_user_id, MAX(id) AS keep_id
                          FROM ptm_feedback
                          GROUP BY ptm_meeting_id, student_id, submitted_by_user_id) AS pf2'),
                function ($join) {
                    $join->on('pf1.ptm_meeting_id', '=', 'pf2.ptm_meeting_id')
                         ->on('pf1.student_id', '=', 'pf2.student_id')
                         ->on(DB::raw('COALESCE(pf1.submitted_by_user_id, 0)'), '=', DB::raw('COALESCE(pf2.submitted_by_user_id, 0)'));
                }
            )
            ->where('pf1.id', '<>', DB::raw('pf2.keep_id'))
            ->pluck('pf1.id');

        if ($duplicates->isNotEmpty()) {
            DB::table('ptm_feedback')->whereIn('id', $duplicates)->delete();
        }

        // 2. Add unique constraint to prevent future duplicates
        Schema::table('ptm_feedback', function (Blueprint $table) {
            $table->unique(
                ['ptm_meeting_id', 'student_id', 'submitted_by_user_id'],
                'ptm_feedback_meeting_student_user_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ptm_feedback', function (Blueprint $table) {
            $table->dropUnique('ptm_feedback_meeting_student_user_unique');
        });
    }
};

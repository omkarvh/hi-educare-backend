<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P4 tail — exposure control for ad-hoc practice.
 *
 * The question bank is SHARED between real papers and self-practice. Until now
 * that was safe because every practice set was hand-picked by a teacher, so a
 * human decided what a student could see. Ad-hoc "practise my weak topics"
 * pulls from the bank itself, and practice shows instant feedback plus the
 * solution — so without a guard a student could be handed next week's question
 * and its worked answer, days before sitting it.
 *
 *  question_banks.practice_excluded    teacher lock: never serve this item in
 *                                      self-practice, whatever the schedule
 *                                      says. For anchor/gold-standard items.
 *                                      Default false — the automatic rule in
 *                                      PracticePoolService does the real work.
 *  online_exams.practice_for_student_id
 *                                      marks a paper as an ad-hoc set belonging
 *                                      to one student. Non-null = hidden from
 *                                      every listing (see PracticePoolService
 *                                      and the scopes on OnlineExam).
 *
 * Why a real column rather than a `meta` JSON flag: it is queried on every
 * listing surface to exclude these rows, so it needs an index, and a nullable
 * FK keeps the ad-hoc paper's ownership honest — deleting a student takes their
 * practice papers with them instead of leaving orphans in the teacher's bank.
 *
 * Guarded with hasTable/hasColumn like every other online-exam migration: the
 * deployed schema has drifted from the archived files.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('question_banks') && !Schema::hasColumn('question_banks', 'practice_excluded')) {
            Schema::table('question_banks', function (Blueprint $table) {
                $table->boolean('practice_excluded')->default(false)->after('is_active');
            });
        }

        if (Schema::hasTable('online_exams') && !Schema::hasColumn('online_exams', 'practice_for_student_id')) {
            Schema::table('online_exams', function (Blueprint $table) {
                $table->unsignedBigInteger('practice_for_student_id')->nullable()->after('created_by');
            });

            $existing = collect(Schema::getIndexes('online_exams'))->pluck('name')->all();

            Schema::table('online_exams', function (Blueprint $table) use ($existing) {
                // Every listing query filters on this, and the ad-hoc rows are
                // the minority — a plain index on the nullable column is what
                // the "hide them" predicate needs.
                if (!in_array('online_exams_practice_for_student_idx', $existing, true)) {
                    $table->index(
                        ['school_id', 'practice_for_student_id'],
                        'online_exams_practice_for_student_idx'
                    );
                }
            });

            if (Schema::hasTable('students')) {
                Schema::table('online_exams', function (Blueprint $table) {
                    $table->foreign('practice_for_student_id', 'online_exams_practice_student_fk')
                        ->references('id')->on('students')
                        ->nullOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('online_exams') && Schema::hasColumn('online_exams', 'practice_for_student_id')) {
            Schema::table('online_exams', function (Blueprint $table) {
                $existing = collect(Schema::getForeignKeys('online_exams'))->pluck('name')->all();

                if (in_array('online_exams_practice_student_fk', $existing, true)) {
                    $table->dropForeign('online_exams_practice_student_fk');
                }

                $indexes = collect(Schema::getIndexes('online_exams'))->pluck('name')->all();

                if (in_array('online_exams_practice_for_student_idx', $indexes, true)) {
                    $table->dropIndex('online_exams_practice_for_student_idx');
                }

                $table->dropColumn('practice_for_student_id');
            });
        }

        if (Schema::hasTable('question_banks') && Schema::hasColumn('question_banks', 'practice_excluded')) {
            Schema::table('question_banks', function (Blueprint $table) {
                $table->dropColumn('practice_excluded');
            });
        }
    }
};

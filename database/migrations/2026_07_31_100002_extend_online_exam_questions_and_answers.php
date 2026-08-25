<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * P0 — the paper's question rows and the student's answer rows.
 *
 * `online_exam_questions`: its archived migration declares no primary key, but
 * the deployed table already has one. That divergence is exactly why nothing
 * here trusts the migration files. Ordering and per-paper marks overrides are
 * added so a question can be worth different marks in different papers without
 * editing the bank.
 *
 * `online_exam_answers`: this table has no `school_id` at all, while
 * Api/V1/Parent/OnlineExamController carries a comment asserting that
 * BelongsToSchool sets one. It does not — the model does not even use the
 * trait. Answers are only reachable through a scoped attempt today so nothing
 * leaks, but any direct query on this table is cross-tenant by default. Adding
 * the column (and backfilling it from the parent attempt) closes that before
 * the module grows the direct queries P3's analytics will need.
 *
 * Note on `is_correct`: the deployed column is ALREADY nullable, so the
 * pending-manual-review state needs no change here. Verified against the live
 * schema rather than assumed from the archived migration, which declares it
 * NOT NULL.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->extendExamQuestions();
        $this->extendAnswers();
    }

    private function extendExamQuestions(): void
    {
        if (!Schema::hasTable('online_exam_questions')) {
            return;
        }

        Schema::table('online_exam_questions', function (Blueprint $table) {
            if (!Schema::hasColumn('online_exam_questions', 'school_id')) {
                $table->unsignedBigInteger('school_id')->nullable()->after('id');
            }

            if (!Schema::hasColumn('online_exam_questions', 'position')) {
                $table->smallInteger('position')->default(0)->after('question_bank_id');
            }

            if (!Schema::hasColumn('online_exam_questions', 'marks')) {
                // NULL = inherit the bank's marks. Only a deliberate per-paper
                // override stores a value.
                $table->decimal('marks', 6, 2)->nullable()->after('position');
            }

            if (!Schema::hasColumn('online_exam_questions', 'negative_marks')) {
                $table->decimal('negative_marks', 6, 2)->nullable()->after('marks');
            }

            if (!Schema::hasColumn('online_exam_questions', 'created_at')) {
                $table->timestamps();
            }
        });

        // Backfill school_id from the parent exam before anything relies on it.
        DB::statement('
            UPDATE online_exam_questions oeq
            INNER JOIN online_exams oe ON oe.id = oeq.online_exam_id
            SET oeq.school_id = oe.school_id
            WHERE oeq.school_id IS NULL
        ');

        // Give each paper's existing questions a stable order (they had none —
        // the player relied on insertion order, which is not guaranteed).
        DB::statement('
            UPDATE online_exam_questions oeq
            INNER JOIN (
                SELECT id, ROW_NUMBER() OVER (PARTITION BY online_exam_id ORDER BY id) AS rn
                FROM online_exam_questions
            ) ranked ON ranked.id = oeq.id
            SET oeq.position = ranked.rn
            WHERE oeq.position = 0
        ');

        $existing = collect(Schema::getIndexes('online_exam_questions'))->pluck('name')->all();

        Schema::table('online_exam_questions', function (Blueprint $table) use ($existing) {
            if (!in_array('online_exam_questions_pair_unique', $existing, true)) {
                $table->unique(['online_exam_id', 'question_bank_id'], 'online_exam_questions_pair_unique');
            }

            if (!in_array('online_exam_questions_school_id_index', $existing, true)) {
                $table->index('school_id', 'online_exam_questions_school_id_index');
            }
        });
    }

    private function extendAnswers(): void
    {
        if (!Schema::hasTable('online_exam_answers')) {
            return;
        }

        Schema::table('online_exam_answers', function (Blueprint $table) {
            if (!Schema::hasColumn('online_exam_answers', 'school_id')) {
                $table->unsignedBigInteger('school_id')->nullable()->after('id');
            }

            if (!Schema::hasColumn('online_exam_answers', 'online_exam_question_id')) {
                // Points at the paper row, not the bank row, so a per-paper
                // marks override is applied at grading time.
                $table->unsignedBigInteger('online_exam_question_id')->nullable()->after('question_bank_id');
            }

            if (!Schema::hasColumn('online_exam_answers', 'response')) {
                // Typed responses (multi-select arrays, matching pairs, blank
                // maps) that a varchar submitted_answer cannot hold.
                // submitted_answer stays and is dual-written for MCQ.
                $table->json('response')->nullable()->after('submitted_answer');
            }

            if (!Schema::hasColumn('online_exam_answers', 'marks_awarded')) {
                $table->decimal('marks_awarded', 6, 2)->default(0)->after('is_correct');
            }

            if (!Schema::hasColumn('online_exam_answers', 'review_status')) {
                $table->string('review_status', 16)->nullable()->after('marks_awarded');
            }

            if (!Schema::hasColumn('online_exam_answers', 'reviewed_by')) {
                $table->unsignedBigInteger('reviewed_by')->nullable()->after('review_status');
            }

            if (!Schema::hasColumn('online_exam_answers', 'reviewer_comment')) {
                $table->text('reviewer_comment')->nullable()->after('reviewed_by');
            }

            if (!Schema::hasColumn('online_exam_answers', 'time_spent_seconds')) {
                $table->unsignedInteger('time_spent_seconds')->default(0)->after('reviewer_comment');
            }

            if (!Schema::hasColumn('online_exam_answers', 'is_marked_for_review')) {
                $table->boolean('is_marked_for_review')->default(false)->after('time_spent_seconds');
            }

            if (!Schema::hasColumn('online_exam_answers', 'visited_at')) {
                $table->timestamp('visited_at')->nullable()->after('is_marked_for_review');
            }

            if (!Schema::hasColumn('online_exam_answers', 'meta')) {
                $table->json('meta')->nullable()->after('visited_at');
            }
        });

        DB::statement('
            UPDATE online_exam_answers oea
            INNER JOIN online_exam_attempts a ON a.id = oea.online_exam_attempt_id
            SET oea.school_id = a.school_id
            WHERE oea.school_id IS NULL
        ');

        DB::statement('
            UPDATE online_exam_answers oea
            INNER JOIN online_exam_attempts a ON a.id = oea.online_exam_attempt_id
            INNER JOIN online_exam_questions oeq
                    ON oeq.online_exam_id = a.online_exam_id
                   AND oeq.question_bank_id = oea.question_bank_id
            SET oea.online_exam_question_id = oeq.id
            WHERE oea.online_exam_question_id IS NULL
        ');

        $existing = collect(Schema::getIndexes('online_exam_answers'))->pluck('name')->all();

        Schema::table('online_exam_answers', function (Blueprint $table) use ($existing) {
            if (!in_array('online_exam_answers_attempt_question_unique', $existing, true)) {
                // The API's updateOrCreate on (attempt, question) already
                // assumes this pair is unique; make the database agree, so a
                // double-tap autosave cannot create two rows for one question.
                $table->unique(
                    ['online_exam_attempt_id', 'question_bank_id'],
                    'online_exam_answers_attempt_question_unique'
                );
            }

            if (!in_array('online_exam_answers_school_id_index', $existing, true)) {
                $table->index('school_id', 'online_exam_answers_school_id_index');
            }

            if (!in_array('online_exam_answers_review_status_index', $existing, true)) {
                // The manual grading queue (P3) reads exactly this.
                $table->index(['school_id', 'review_status'], 'online_exam_answers_review_status_index');
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('online_exam_answers')) {
            $existing = collect(Schema::getIndexes('online_exam_answers'))->pluck('name')->all();

            Schema::table('online_exam_answers', function (Blueprint $table) use ($existing) {
                foreach ([
                    'online_exam_answers_attempt_question_unique',
                    'online_exam_answers_school_id_index',
                    'online_exam_answers_review_status_index',
                ] as $index) {
                    if (in_array($index, $existing, true)) {
                        $table->dropIndex($index);
                    }
                }
            });

            Schema::table('online_exam_answers', function (Blueprint $table) {
                foreach ([
                    'school_id', 'online_exam_question_id', 'response', 'marks_awarded',
                    'review_status', 'reviewed_by', 'reviewer_comment',
                    'time_spent_seconds', 'is_marked_for_review', 'visited_at', 'meta',
                ] as $column) {
                    if (Schema::hasColumn('online_exam_answers', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('online_exam_questions')) {
            $existing = collect(Schema::getIndexes('online_exam_questions'))->pluck('name')->all();

            Schema::table('online_exam_questions', function (Blueprint $table) use ($existing) {
                foreach ([
                    'online_exam_questions_pair_unique',
                    'online_exam_questions_school_id_index',
                ] as $index) {
                    if (in_array($index, $existing, true)) {
                        $table->dropIndex($index);
                    }
                }
            });

            Schema::table('online_exam_questions', function (Blueprint $table) {
                foreach (['school_id', 'position', 'marks', 'negative_marks'] as $column) {
                    if (Schema::hasColumn('online_exam_questions', $column)) {
                        $table->dropColumn($column);
                    }
                }

                if (Schema::hasColumn('online_exam_questions', 'created_at')) {
                    $table->dropTimestamps();
                }
            });
        }
    }
};

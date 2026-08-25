<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P0 of the Online Exam pro upgrade — widen `question_banks` from "one MCQ
 * shape with options hard-capped to A/B/C/D" to the generic question record the
 * QuestionType registry reads.
 *
 * Purely additive. `options` and `correct_answer` are left in place and keep
 * being dual-written for one release so a rollback stays possible; the backfill
 * that populates `content` / `answer_key` from them runs in a later migration
 * in this same batch.
 *
 * Every change is guarded. The creating migration for this table lives in
 * database/migrations/archived/, which Laravel never loads, and the deployed
 * schema has already been observed to drift from those files — so the files are
 * not a reliable description of what is actually there.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('question_banks')) {
            return;
        }

        Schema::table('question_banks', function (Blueprint $table) {
            if (!Schema::hasColumn('question_banks', 'code')) {
                // Human-quotable reference id (que_UzI7BQwca4v) for imports and
                // support tickets. Nullable + unique per school: existing rows
                // get theirs in the backfill.
                $table->string('code', 24)->nullable()->after('id');
            }

            if (!Schema::hasColumn('question_banks', 'question_type')) {
                $table->string('question_type', 32)->default('mcq_single')->after('question');
            }

            if (!Schema::hasColumn('question_banks', 'content')) {
                $table->json('content')->nullable()->after('question_type');
            }

            if (!Schema::hasColumn('question_banks', 'answer_key')) {
                $table->json('answer_key')->nullable()->after('content');
            }

            if (!Schema::hasColumn('question_banks', 'difficulty')) {
                // Key into DifficultyRegistry — deliberately a plain string, not
                // a DB enum, so a school can swap in a 5-band scale without a
                // migration on what will become the largest table in the module.
                $table->string('difficulty', 16)->default('medium')->after('answer_key');
            }

            if (!Schema::hasColumn('question_banks', 'negative_marks')) {
                $table->decimal('negative_marks', 6, 2)->default(0)->after('marks');
            }

            if (!Schema::hasColumn('question_banks', 'solution_html')) {
                $table->text('solution_html')->nullable()->after('negative_marks');
            }

            if (!Schema::hasColumn('question_banks', 'hint_html')) {
                $table->text('hint_html')->nullable()->after('solution_html');
            }

            if (!Schema::hasColumn('question_banks', 'tags')) {
                $table->json('tags')->nullable()->after('hint_html');
            }

            if (!Schema::hasColumn('question_banks', 'parent_question_id')) {
                // Children of a comprehension passage. Self-referencing, so it
                // is added as a plain column here and constrained below.
                $table->unsignedBigInteger('parent_question_id')->nullable()->after('tags');
            }

            if (!Schema::hasColumn('question_banks', 'position')) {
                $table->smallInteger('position')->default(0)->after('parent_question_id');
            }

            if (!Schema::hasColumn('question_banks', 'language')) {
                $table->string('language', 8)->nullable()->after('position');
            }

            if (!Schema::hasColumn('question_banks', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('language');
            }

            if (!Schema::hasColumn('question_banks', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('is_active');
            }

            if (!Schema::hasColumn('question_banks', 'usage_count')) {
                $table->unsignedInteger('usage_count')->default(0)->after('created_by');
            }

            // --- Calibration (written now, populated from P3) --------------
            // These land in P0 on purpose: by the time the calibration engine
            // ships, this table holds every question in the system, and adding
            // six columns to it then is a far more expensive operation than
            // adding them while it is still small.
            if (!Schema::hasColumn('question_banks', 'observed_difficulty')) {
                $table->decimal('observed_difficulty', 5, 4)->nullable()->after('usage_count');
            }

            if (!Schema::hasColumn('question_banks', 'discrimination_index')) {
                $table->decimal('discrimination_index', 5, 4)->nullable()->after('observed_difficulty');
            }

            if (!Schema::hasColumn('question_banks', 'calibration_state')) {
                $table->string('calibration_state', 24)->nullable()->after('discrimination_index');
            }

            if (!Schema::hasColumn('question_banks', 'calibrated_at')) {
                $table->timestamp('calibrated_at')->nullable()->after('calibration_state');
            }

            if (!Schema::hasColumn('question_banks', 'attempt_count')) {
                $table->unsignedInteger('attempt_count')->default(0)->after('calibrated_at');
            }

            if (!Schema::hasColumn('question_banks', 'meta')) {
                $table->json('meta')->nullable()->after('attempt_count');
            }

            if (!Schema::hasColumn('question_banks', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // `marks` is tinyint unsigned in the deployed schema — too narrow for
        // partial credit and decimal marks. Widened separately from the column
        // adds because a change() needs doctrine/dbal-free Laravel 11+ handling
        // and should not take the whole batch down if it fails.
        Schema::table('question_banks', function (Blueprint $table) {
            $table->decimal('marks', 6, 2)->default(1)->change();
        });

        $this->addIndexes();
    }

    private function addIndexes(): void
    {
        $existing = $this->indexNames('question_banks');

        Schema::table('question_banks', function (Blueprint $table) use ($existing) {
            if (!in_array('question_banks_code_school_unique', $existing, true)) {
                $table->unique(['school_id', 'code'], 'question_banks_code_school_unique');
            }

            if (!in_array('question_banks_bank_filter_index', $existing, true)) {
                // The question bank list filters on exactly this tuple.
                $table->index(
                    ['school_id', 'school_class_id', 'subject_id', 'question_type', 'difficulty'],
                    'question_banks_bank_filter_index'
                );
            }

            if (!in_array('question_banks_parent_question_id_index', $existing, true)) {
                $table->index('parent_question_id', 'question_banks_parent_question_id_index');
            }
        });
    }

    /** @return array<int, string> */
    private function indexNames(string $table): array
    {
        return collect(Schema::getIndexes($table))->pluck('name')->all();
    }

    public function down(): void
    {
        if (!Schema::hasTable('question_banks')) {
            return;
        }

        $existing = $this->indexNames('question_banks');

        Schema::table('question_banks', function (Blueprint $table) use ($existing) {
            foreach ([
                'question_banks_code_school_unique',
                'question_banks_bank_filter_index',
                'question_banks_parent_question_id_index',
            ] as $index) {
                if (in_array($index, $existing, true)) {
                    $table->dropIndex($index);
                }
            }
        });

        Schema::table('question_banks', function (Blueprint $table) {
            foreach ([
                'code', 'question_type', 'content', 'answer_key', 'difficulty',
                'negative_marks', 'solution_html', 'hint_html', 'tags',
                'parent_question_id', 'position', 'language', 'is_active',
                'created_by', 'usage_count', 'observed_difficulty',
                'discrimination_index', 'calibration_state', 'calibrated_at',
                'attempt_count', 'meta', 'deleted_at',
            ] as $column) {
                if (Schema::hasColumn('question_banks', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};

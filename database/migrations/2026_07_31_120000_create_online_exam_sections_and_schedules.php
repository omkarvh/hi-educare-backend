<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P2 — the tables that break the module's two structural ceilings.
 *
 * BEFORE: one paper = one flat list of questions = one class + one section =
 * one time window. A paper could not have sections with their own timers, and
 * running the same paper for 4B as well as 4A meant duplicating it.
 *
 * `online_exam_sections`   — a paper is now an ordered list of sections, each
 *                            with an optional timer, cutoff and difficulty
 *                            blueprint.
 * `online_exam_schedules`  — a paper can be scheduled many times; each schedule
 *   + `_targets`             targets any number of class/section pairs.
 * `online_exam_attempt_sections` — per-section timing and score for an attempt.
 *
 * The exam's own school_class_id / section_id / start_time / end_time columns
 * are LEFT IN PLACE and keep being written. The backfill in the next migration
 * mirrors them into a schedule, so every existing query keeps working while the
 * new path is adopted. They are retired once nothing reads them.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('online_exam_sections')) {
            Schema::create('online_exam_sections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('online_exam_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->unsignedSmallInteger('position')->default(0);
                $table->text('instructions_html')->nullable();
                // Null = the section is not separately timed and simply shares
                // the paper's overall duration.
                $table->unsignedSmallInteger('duration_minutes')->nullable();
                $table->decimal('marks_per_question', 6, 2)->nullable();
                $table->decimal('negative_marks', 6, 2)->nullable();
                $table->decimal('cutoff_percentage', 5, 2)->nullable();
                $table->boolean('is_optional')->default(false);
                // Random n-of-m: pick this many from the section's pool.
                $table->unsignedSmallInteger('pick_count')->nullable();
                // {"easy":10,"medium":5,"hard":5}. When set, picking happens
                // WITHIN each band so every student's variant has an identical
                // difficulty profile — otherwise random papers are quietly
                // unfair and the complaint is unanswerable.
                $table->json('difficulty_blueprint')->nullable();
                $table->timestamps();

                $table->index(['online_exam_id', 'position'], 'online_exam_sections_order_index');
            });
        }

        if (!Schema::hasTable('online_exam_schedules')) {
            Schema::create('online_exam_schedules', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('online_exam_id')->constrained()->cascadeOnDelete();
                $table->string('title')->nullable();
                $table->dateTime('starts_at');
                $table->dateTime('ends_at');
                $table->unsignedSmallInteger('duration_minutes')->nullable();
                $table->unsignedSmallInteger('max_attempts')->nullable();
                $table->string('access_code', 32)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['online_exam_id', 'starts_at'], 'online_exam_schedules_window_index');
                $table->index(['school_id', 'is_active'], 'online_exam_schedules_active_index');
            });
        }

        if (!Schema::hasTable('online_exam_schedule_targets')) {
            Schema::create('online_exam_schedule_targets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('online_exam_schedule_id')->constrained()->cascadeOnDelete();
                $table->foreignId('school_class_id')->constrained()->cascadeOnDelete();
                // Null section = the whole class, every section.
                $table->unsignedBigInteger('section_id')->nullable();
                $table->timestamps();

                $table->unique(
                    ['online_exam_schedule_id', 'school_class_id', 'section_id'],
                    'online_exam_schedule_targets_unique'
                );
                $table->index('school_class_id', 'online_exam_schedule_targets_class_index');
            });

            Schema::table('online_exam_schedule_targets', function (Blueprint $table) {
                $table->foreign('section_id')->references('id')->on('sections')->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('online_exam_attempt_sections')) {
            Schema::create('online_exam_attempt_sections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('online_exam_attempt_id')->constrained()->cascadeOnDelete();
                $table->foreignId('online_exam_section_id')->constrained()->cascadeOnDelete();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->decimal('score', 8, 2)->nullable();
                $table->decimal('max_score', 8, 2)->nullable();
                $table->boolean('is_locked')->default(false);
                $table->boolean('cutoff_met')->nullable();
                $table->timestamps();

                $table->unique(
                    ['online_exam_attempt_id', 'online_exam_section_id'],
                    'online_exam_attempt_sections_unique'
                );
            });
        }

        // The section a paper question belongs to. Nullable so the column can
        // be added before the backfill assigns one.
        if (Schema::hasTable('online_exam_questions')
            && !Schema::hasColumn('online_exam_questions', 'online_exam_section_id')) {
            Schema::table('online_exam_questions', function (Blueprint $table) {
                $table->unsignedBigInteger('online_exam_section_id')->nullable()->after('online_exam_id');
                $table->index('online_exam_section_id', 'online_exam_questions_section_index');
            });

            Schema::table('online_exam_questions', function (Blueprint $table) {
                $table->foreign('online_exam_section_id')
                    ->references('id')->on('online_exam_sections')
                    ->nullOnDelete();
            });
        }

        // Which schedule an attempt was sat under.
        if (Schema::hasTable('online_exam_attempts')
            && !Schema::hasColumn('online_exam_attempts', 'online_exam_schedule_id')) {
            Schema::table('online_exam_attempts', function (Blueprint $table) {
                $table->unsignedBigInteger('online_exam_schedule_id')->nullable()->after('online_exam_id');
                $table->index('online_exam_schedule_id', 'online_exam_attempts_schedule_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('online_exam_attempts')
            && Schema::hasColumn('online_exam_attempts', 'online_exam_schedule_id')) {
            Schema::table('online_exam_attempts', function (Blueprint $table) {
                $table->dropIndex('online_exam_attempts_schedule_index');
                $table->dropColumn('online_exam_schedule_id');
            });
        }

        if (Schema::hasTable('online_exam_questions')
            && Schema::hasColumn('online_exam_questions', 'online_exam_section_id')) {
            Schema::table('online_exam_questions', function (Blueprint $table) {
                $table->dropForeign(['online_exam_section_id']);
                $table->dropIndex('online_exam_questions_section_index');
                $table->dropColumn('online_exam_section_id');
            });
        }

        Schema::dropIfExists('online_exam_attempt_sections');

        if (Schema::hasTable('online_exam_schedule_targets')) {
            Schema::table('online_exam_schedule_targets', function (Blueprint $table) {
                $table->dropForeign(['section_id']);
            });
            Schema::dropIfExists('online_exam_schedule_targets');
        }

        Schema::dropIfExists('online_exam_schedules');
        Schema::dropIfExists('online_exam_sections');
    }
};

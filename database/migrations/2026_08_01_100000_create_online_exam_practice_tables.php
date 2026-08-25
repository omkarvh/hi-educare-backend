<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P4 — the substrate for adaptive practice and topic-mastery reporting (§4.12).
 *
 *  online_exam_practice_progress  one row per student × bank question: how often
 *                                 they've seen it, got it right, their current
 *                                 streak and a 0–100 mastery estimate.
 *  online_exam_topic_bands        one row per student × topic: where the §3.4f
 *                                 adaptive ladder currently stands for them.
 *
 * Kept separate so the next-question picker reads one small indexed band row
 * instead of aggregating hundreds of progress rows on every pick.
 *
 * Guarded with hasTable/hasColumn like every other online-exam migration: the
 * deployed schema has drifted from the archived files, so nothing here trusts a
 * table's absence.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('online_exam_practice_progress')) {
            Schema::create('online_exam_practice_progress', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('question_bank_id');
                $table->unsignedBigInteger('question_topic_id')->nullable()->index();
                $table->string('difficulty', 32)->nullable();
                $table->unsignedInteger('seen_count')->default(0);
                $table->unsignedInteger('correct_count')->default(0);
                $table->smallInteger('streak')->default(0); // +ve correct run, -ve wrong run
                $table->timestamp('last_seen_at')->nullable();
                $table->decimal('mastery', 5, 2)->default(0);
                $table->timestamps();

                // The picker's hot lookup: this student's history for a question.
                $table->unique(['student_id', 'question_bank_id'], 'oepp_student_question_unique');
                $table->index(['school_id', 'student_id', 'question_topic_id'], 'oepp_topic_idx');
            });
        }

        if (!Schema::hasTable('online_exam_topic_bands')) {
            Schema::create('online_exam_topic_bands', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('school_id')->index();
                $table->unsignedBigInteger('student_id');
                $table->unsignedBigInteger('question_topic_id');
                $table->string('current_difficulty', 32)->nullable();
                $table->unsignedSmallInteger('ordinal')->default(1);
                // Consecutive-outcome counter AT the current band: +ve a correct
                // run, -ve a wrong run. Two in a row steps the ladder (§3.4f).
                $table->smallInteger('streak')->default(0);
                $table->timestamps();

                $table->unique(['student_id', 'question_topic_id'], 'oetb_student_topic_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('online_exam_practice_progress');
        Schema::dropIfExists('online_exam_topic_bands');
    }
};

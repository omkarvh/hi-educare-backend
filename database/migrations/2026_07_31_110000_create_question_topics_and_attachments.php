<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P1 — the two tables the question bank needs to stop being a flat list.
 *
 * `question_topics` is a deliberately shallow tree (chapter → topic, enforced
 * by convention rather than a depth column). Two levels covers how syllabi are
 * actually written, and an arbitrary-depth tree would make the blueprint
 * picker and the topic heatmap materially harder for no real gain.
 *
 * `question_attachments` is a table rather than a JSON column on the question
 * because files need lifecycle: Media::delete() on removal, a size for the
 * Storage Center to account for, and an orphan sweep. A JSON blob gives none of
 * that and quietly accumulates dead files in the bucket.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('question_topics')) {
            Schema::create('question_topics', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
                // Self-reference: a null parent is a chapter, a set parent is a
                // topic inside it.
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->string('name');
                $table->string('code', 32)->nullable();
                $table->unsignedSmallInteger('position')->default(0);
                $table->timestamps();
                $table->softDeletes();

                $table->index(['school_id', 'subject_id'], 'question_topics_scope_index');
                $table->index('parent_id', 'question_topics_parent_index');
            });

            Schema::table('question_topics', function (Blueprint $table) {
                $table->foreign('parent_id')
                    ->references('id')->on('question_topics')
                    ->cascadeOnDelete();
            });
        }

        if (!Schema::hasTable('question_attachments')) {
            Schema::create('question_attachments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('school_id')->constrained()->cascadeOnDelete();
                $table->foreignId('question_bank_id')->constrained()->cascadeOnDelete();
                // image | audio | video | pdf. A plain string, not a DB enum —
                // adding a kind should never be a migration on this table.
                $table->string('kind', 16);
                $table->string('path');
                $table->string('original_name')->nullable();
                $table->string('mime', 128)->nullable();
                $table->unsignedBigInteger('size_bytes')->default(0);
                $table->string('caption')->nullable();
                $table->unsignedSmallInteger('position')->default(0);
                $table->timestamps();

                $table->index(['question_bank_id', 'position'], 'question_attachments_order_index');
                $table->index('school_id', 'question_attachments_school_index');
            });
        }

        // The question bank's topic link (the column was reserved in P0's plan
        // but not added, because the table it points at did not exist yet).
        if (Schema::hasTable('question_banks') && !Schema::hasColumn('question_banks', 'question_topic_id')) {
            Schema::table('question_banks', function (Blueprint $table) {
                $table->unsignedBigInteger('question_topic_id')->nullable()->after('difficulty');
                $table->index('question_topic_id', 'question_banks_topic_index');
            });

            Schema::table('question_banks', function (Blueprint $table) {
                $table->foreign('question_topic_id')
                    ->references('id')->on('question_topics')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('question_banks') && Schema::hasColumn('question_banks', 'question_topic_id')) {
            Schema::table('question_banks', function (Blueprint $table) {
                $table->dropForeign(['question_topic_id']);
                $table->dropIndex('question_banks_topic_index');
                $table->dropColumn('question_topic_id');
            });
        }

        Schema::dropIfExists('question_attachments');

        if (Schema::hasTable('question_topics')) {
            Schema::table('question_topics', function (Blueprint $table) {
                $table->dropForeign(['parent_id']);
            });
            Schema::dropIfExists('question_topics');
        }
    }
};

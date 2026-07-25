<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan line items — syllabus-linked topics, plus post-week coverage reconciliation
 * back into the classworks (logbook) record.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_plan_topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_plan_id')->constrained('lesson_plans')->cascadeOnDelete();

            // Chapter/topic pulled from the Syllabus tree; nullable for ad-hoc topics.
            $table->foreignId('syllabus_id')->nullable()->constrained('syllabuses')->nullOnDelete();
            // Snapshot/label so a report survives a later syllabus rename/delete.
            $table->string('topic_text');
            $table->integer('sort_order')->default(0);

            // Post-week coverage (filled after week_end_date).
            $table->enum('coverage_status', ['pending', 'covered', 'partial', 'not_covered'])
                ->default('pending');
            $table->text('coverage_reason')->nullable();
            // Auto-created/linked logbook entry on 'covered'/'partial' — closes the loop.
            $table->foreignId('classwork_id')->nullable()->constrained('classworks')->nullOnDelete();
            $table->date('covered_on')->nullable();

            $table->timestamps();

            $table->index(['lesson_plan_id', 'sort_order']);
            $table->index(['school_id', 'coverage_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_plan_topics');
    }
};

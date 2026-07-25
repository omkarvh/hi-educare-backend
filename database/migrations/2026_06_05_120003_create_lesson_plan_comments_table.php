<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-section inline reviewer comments (e.g. "more activity-based methods for
 * this chapter"). Shown highlighted to the teacher; resolved on revision.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_plan_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_plan_id')->constrained('lesson_plans')->cascadeOnDelete();
            // Set when the comment targets a specific topic row.
            $table->foreignId('lesson_plan_topic_id')->nullable()->constrained('lesson_plan_topics')->nullOnDelete();

            $table->enum('section', ['objectives', 'methods', 'aids', 'homework', 'topic', 'general']);
            // null reviewer = admin/principal (no staff record).
            $table->foreignId('reviewer_staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->text('comment');
            $table->boolean('is_resolved')->default(false);

            $table->timestamps();

            $table->index(['lesson_plan_id', 'is_resolved']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_plan_comments');
    }
};

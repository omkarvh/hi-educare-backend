<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lesson plan header — one weekly plan per teacher × subject × section × week.
 * The forward-looking counterpart to classworks (which records what WAS taught).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->nullable()->constrained()->nullOnDelete();

            // The teacher who owns the plan.
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('section_id')->constrained('sections')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();

            $table->date('week_start_date');
            $table->date('week_end_date');

            $table->string('title')->nullable();
            $table->text('learning_objectives')->nullable();
            // JSON arrays so new methods/aids need no migration.
            $table->json('teaching_methods')->nullable();
            $table->json('teaching_aids')->nullable();
            $table->text('homework_planned')->nullable();
            $table->unsignedSmallInteger('planned_periods')->nullable();

            $table->enum('status', ['draft', 'pending_hod', 'pending_principal', 'approved', 'rejected'])
                ->default('draft');
            $table->unsignedInteger('revision_count')->default(0);

            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('hod_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamp('hod_action_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            $table->timestamps();

            // Prevents duplicate plans for the same week/section/subject; makes
            // clone-from-previous-week idempotent.
            $table->unique(
                ['school_id', 'academic_session_id', 'section_id', 'subject_id', 'week_start_date', 'staff_id'],
                'lesson_plans_week_unique'
            );
            $table->index(['school_id', 'status']);
            $table->index(['staff_id', 'week_start_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_plans');
    }
};

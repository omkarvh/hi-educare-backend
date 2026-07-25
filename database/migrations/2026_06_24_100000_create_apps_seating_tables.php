<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seating Arrangement Generator — Apps Center tool tables.
 *
 * All tables are `apps_seating_*` prefixed and school-scoped. The tool reads
 * core tables (exams, students, classes) but writes only here.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── Physical hall registry (the tool owns this; no core room model exists) ──
        Schema::create('apps_exam_halls', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('name', 150);
            $table->string('code', 30)->nullable();
            $table->string('building', 120)->nullable();
            $table->string('floor', 60)->nullable();
            $table->unsignedSmallInteger('rows')->default(1);
            $table->unsignedSmallInteger('columns')->default(1);
            $table->unsignedSmallInteger('seats_per_position')->default(1);
            $table->unsignedInteger('capacity')->default(0);
            $table->json('layout_json')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('notes', 500)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'is_active'], 'seat_hall_school_active');
        });

        // ── A generated seating plan (one per exam-day sitting) ──
        Schema::create('apps_seating_plans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('exam_id');
            $table->unsignedBigInteger('academic_session_id')->nullable();
            $table->string('name', 200);
            $table->date('sitting_date')->nullable();
            $table->enum('strategy', ['sequential', 'interleaved', 'snake'])->default('interleaved');
            $table->unsignedSmallInteger('seat_gap')->default(0);
            $table->enum('fill_order', ['column', 'row'])->default('column');
            $table->json('scope_json')->nullable();      // [{class_id, section_id?}]
            $table->json('settings_json')->nullable();
            $table->enum('status', ['draft', 'finalized'])->default('draft');
            $table->unsignedInteger('total_students')->default(0);
            $table->unsignedInteger('total_capacity')->default(0);
            $table->unsignedBigInteger('generated_by')->nullable();
            $table->unsignedBigInteger('finalized_by')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'exam_id'], 'seat_plan_school_exam');
        });

        // ── Halls used by a plan ──
        Schema::create('apps_seating_plan_halls', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('hall_id');
            $table->unsignedInteger('capacity_override')->nullable();
            $table->unsignedInteger('sort_order')->default(0);

            $table->foreign('plan_id')->references('id')->on('apps_seating_plans')->cascadeOnDelete();
            $table->foreign('hall_id')->references('id')->on('apps_exam_halls')->cascadeOnDelete();
            $table->unique(['plan_id', 'hall_id'], 'seat_plan_hall_unique');
        });

        // ── The actual seat assignments ──
        Schema::create('apps_seating_allocations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('hall_id');
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('class_id_snapshot')->nullable();
            $table->unsignedBigInteger('section_id_snapshot')->nullable();
            $table->string('roll_no_snapshot', 50)->nullable();
            $table->string('student_name_snapshot', 200)->nullable();
            $table->string('admission_no_snapshot', 50)->nullable();
            $table->unsignedSmallInteger('row_no')->default(0);
            $table->unsignedSmallInteger('column_no')->default(0);
            $table->unsignedSmallInteger('position_no')->default(1);
            $table->unsignedInteger('seat_no')->default(0);
            $table->string('seat_label', 30);
            $table->boolean('is_locked')->default(false);
            $table->timestamps();

            $table->foreign('plan_id')->references('id')->on('apps_seating_plans')->cascadeOnDelete();
            $table->foreign('hall_id')->references('id')->on('apps_exam_halls')->cascadeOnDelete();
            $table->unique(['plan_id', 'student_id'], 'seat_alloc_plan_student');
            $table->unique(['plan_id', 'hall_id', 'seat_label'], 'seat_alloc_plan_hall_seat');
            $table->index(['plan_id', 'hall_id'], 'seat_alloc_plan_hall');
        });

        // ── Invigilator duty roster (Phase 4) ──
        Schema::create('apps_seating_invigilators', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('hall_id');
            $table->unsignedBigInteger('staff_id');
            $table->enum('role', ['chief', 'assistant'])->default('assistant');
            $table->timestamps();

            $table->foreign('plan_id')->references('id')->on('apps_seating_plans')->cascadeOnDelete();
            $table->foreign('hall_id')->references('id')->on('apps_exam_halls')->cascadeOnDelete();
            $table->unique(['plan_id', 'hall_id', 'staff_id'], 'seat_invig_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apps_seating_invigilators');
        Schema::dropIfExists('apps_seating_allocations');
        Schema::dropIfExists('apps_seating_plan_halls');
        Schema::dropIfExists('apps_seating_plans');
        Schema::dropIfExists('apps_exam_halls');
    }
};

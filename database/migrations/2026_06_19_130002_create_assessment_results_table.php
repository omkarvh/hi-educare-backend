<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Continuous Assessment — one row per student per occurrence.
 *
 * No `status` column by design: state is derived (`marks_obtained === null`
 * → pending, else entered; visible to parents iff the occurrence is
 * published). `percentage` is denormalised on save so analytics across
 * heterogeneous tests (varying total_marks) stay a cheap indexed read.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_occurrence_id')->constrained('assessment_occurrences')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();

            $table->decimal('marks_obtained', 8, 2)->nullable(); // null = not yet entered
            $table->decimal('max_marks', 8, 2);                  // snapshot of total_marks at entry — history never rewrites
            $table->decimal('percentage', 5, 2)->nullable();     // denormalised for fast cross-test analytics
            $table->string('attendance_status')->default('present'); // AttendanceStatus enum

            $table->string('answer_sheet_path')->nullable();     // optional, private disk
            $table->text('remarks')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('staff')->nullOnDelete();

            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['assessment_occurrence_id', 'student_id'], 'assess_results_occ_student_uniq'); // integrity + concurrency-safe updateOrCreate
            $table->index(['school_id', 'student_id'], 'assess_results_school_student_idx');             // student trend queries
            $table->index(['school_id', 'assessment_occurrence_id'], 'assess_results_school_occ_idx');   // grid load
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_results');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Immutable "result of record" snapshot, frozen at publish time by the
 * ResultComputationService (Phase 2). Both the report card and the analytics /
 * public portal read this snapshot rather than recomputing from raw marks, so a
 * published result can never silently change.
 *
 * Corrections after lock write a NEW version (version+1, is_current flips) — a
 * formal "Revised Result" — instead of overwriting. Created here as foundation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('exam_id')->constrained()->onDelete('cascade');
            $table->foreignId('student_id')->constrained()->onDelete('cascade');
            $table->foreignId('school_class_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('section_id')->nullable()->constrained()->onDelete('cascade');

            // Versioning — supports "Revised Result"
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_current')->default(true);
            $table->string('revised_reason')->nullable();

            // Aggregates
            $table->decimal('total_max', 10, 2)->default(0);
            $table->decimal('total_obtained', 10, 2)->default(0);
            $table->decimal('percentage', 6, 2)->default(0);
            $table->string('overall_grade')->nullable();
            $table->enum('result_status', ['pass', 'fail', 'compartment', 'absent', 'withheld'])->default('pass');
            $table->string('division')->nullable();

            // Both ranking policies stored; publication.display_rank picks which to show
            $table->unsignedInteger('rank_total')->nullable();
            $table->unsignedInteger('rank_weighted')->nullable();

            // Per-subject breakdown
            $table->json('subjects_json')->nullable();

            $table->boolean('published')->default(false);
            $table->boolean('locked')->default(false);
            $table->dateTime('computed_at')->nullable();

            $table->timestamps();

            $table->index(['exam_id', 'student_id', 'is_current']);
            $table->index(['exam_id', 'school_class_id', 'section_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_results');
    }
};

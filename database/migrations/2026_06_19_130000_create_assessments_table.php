<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Continuous Assessment — the reusable test definition (blueprint).
 *
 * Classification columns (`type`, `frequency`, `conducted_via`) are plain
 * strings cast to PHP enums at the model layer, never DB enums — so adding a
 * value is a one-line code change, never a migration on this table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->nullable()->constrained()->nullOnDelete();

            $table->string('title');
            $table->string('type')->default('quiz'); // AssessmentType enum

            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete(); // null = whole class

            $table->decimal('total_marks', 8, 2);
            $table->decimal('passing_marks', 8, 2)->nullable();
            $table->decimal('weightage', 6, 2)->nullable(); // forward-compat: weighted aggregation / future report-card sync

            $table->string('frequency')->default('once');   // Frequency enum
            $table->string('conducted_via')->nullable();     // ConductedVia enum — record-only, app stays uninvolved
            $table->text('instructions')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('staff')->nullOnDelete();

            $table->json('meta')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['school_id', 'academic_session_id', 'school_class_id', 'subject_id'], 'assessments_scope_idx');
            $table->index(['school_id', 'type'], 'assessments_school_type_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};

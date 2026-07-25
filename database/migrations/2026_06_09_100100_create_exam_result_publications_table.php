<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The single source of truth for whether an exam's result is visible — for BOTH
 * the generated report card and the uploaded PDF marksheet channels.
 *
 * Scope: one row per exam, optionally narrowed to a class and/or section
 * (null = "all"). This lets a school release Class 10 while withholding Class 9.
 *
 * Used heavily in Phase 2; created here as part of the Phase 0 foundation.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_result_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('exam_id')->constrained()->onDelete('cascade');
            $table->foreignId('school_class_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('section_id')->nullable()->constrained()->onDelete('cascade');

            $table->boolean('is_published')->default(false);
            $table->dateTime('published_at')->nullable();
            $table->dateTime('scheduled_release_at')->nullable();

            // Fee-defaulter lock (configurable per exam, same semantics as admit card)
            $table->enum('fee_lock_mode', ['off', 'soft', 'hard'])->default('off');
            $table->decimal('max_allowed_due', 12, 2)->nullable();

            // School-scoped public portal opt-in
            $table->boolean('is_public')->default(false);
            $table->boolean('show_public_toppers')->default(false);
            $table->enum('display_rank', ['total', 'weighted'])->default('total');

            $table->dateTime('notified_at')->nullable();

            $table->timestamps();

            $table->unique(['exam_id', 'school_class_id', 'section_id'], 'exam_result_pub_scope_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_result_publications');
    }
};

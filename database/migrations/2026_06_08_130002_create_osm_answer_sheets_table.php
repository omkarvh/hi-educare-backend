<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per student's scanned answer script. Original upload lives on a
 * PRIVATE disk (never public) and is served through an authenticated route.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('osm_answer_sheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('osm_session_id')->constrained('osm_sessions')->cascadeOnDelete();
            $table->foreignId('academic_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();

            // Anonymous handle for blind marking; barcode/QR payload.
            $table->string('code')->nullable();

            $table->unsignedInteger('page_count')->default(0);
            $table->string('file_path')->nullable();   // original upload (PDF or single image)
            $table->string('file_mime')->nullable();   // drives the client renderer

            $table->enum('status', ['pending', 'assigned', 'evaluating', 'evaluated', 'moderation', 'finalized', 'rejected'])
                ->default('pending');

            $table->foreignId('assigned_evaluator_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->dateTime('assigned_at')->nullable();
            $table->dateTime('evaluated_at')->nullable();

            $table->decimal('total_score', 6, 2)->nullable();
            $table->unsignedInteger('evaluation_time_seconds')->nullable();
            $table->string('reject_reason')->nullable();

            $table->timestamps();

            $table->unique(['osm_session_id', 'student_id']);
            $table->unique(['osm_session_id', 'code']);
            $table->index(['osm_session_id', 'status']);
            $table->index('assigned_evaluator_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('osm_answer_sheets');
    }
};

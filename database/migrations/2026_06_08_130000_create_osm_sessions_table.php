<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * OSM (On-Screen Marking) — top-level entity: one evaluation drive per
 * exam + class + (section) + subject paper.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('osm_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->nullable()->constrained()->nullOnDelete();

            // Optional link to the existing offline-exam pipeline (enables Phase-4 sync).
            $table->foreignId('exam_id')->nullable()->constrained('exams')->nullOnDelete();
            $table->foreignId('exam_type_id')->nullable()->constrained('exam_types')->nullOnDelete();

            $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();

            $table->string('title');
            $table->decimal('total_marks', 6, 2)->default(0);

            $table->enum('status', ['draft', 'uploading', 'ready', 'evaluating', 'moderation', 'completed', 'archived'])
                ->default('draft');

            // 0 = none, 1 = single moderator, 2 = chief examiner (future-proof for Q4).
            $table->unsignedTinyInteger('moderation_level')->default(0);

            $table->dateTime('evaluation_deadline')->nullable();
            $table->boolean('allow_annotations')->default(true);
            $table->boolean('anonymous_mode')->default(false);
            $table->boolean('sync_to_report_card')->default(false);

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'academic_session_id', 'status']);
            $table->index(['school_class_id', 'section_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('osm_sessions');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-question marks for a sheet — the core "who gave what score" record
 * (Auditable on the model).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('osm_marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('osm_answer_sheet_id')->constrained('osm_answer_sheets')->cascadeOnDelete();
            $table->foreignId('osm_question_id')->constrained('osm_questions')->cascadeOnDelete();

            $table->decimal('marks_awarded', 6, 2)->nullable(); // null = not yet marked
            $table->foreignId('evaluator_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->text('comment')->nullable();

            $table->timestamps();

            $table->unique(['osm_answer_sheet_id', 'osm_question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('osm_marks');
    }
};

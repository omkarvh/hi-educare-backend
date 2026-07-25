<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mark-override audit trail (Phase 3 feature — schema created now).
 * `moderation_level` future-proofs for 1 (moderator) → 2 (chief examiner).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('osm_moderation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('osm_answer_sheet_id')->constrained('osm_answer_sheets')->cascadeOnDelete();
            $table->foreignId('osm_question_id')->nullable()->constrained('osm_questions')->nullOnDelete();

            $table->unsignedTinyInteger('moderation_level')->default(1);
            $table->decimal('original_marks', 6, 2)->nullable();
            $table->decimal('revised_marks', 6, 2)->nullable();
            $table->foreignId('moderator_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->text('reason')->nullable();

            $table->timestamps();

            $table->index('osm_answer_sheet_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('osm_moderation_logs');
    }
};

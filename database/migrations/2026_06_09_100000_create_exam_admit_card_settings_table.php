<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-exam Admit Card release & lock configuration.
 *
 * One row per exam. The presence (or absence) of a row is meaningful:
 * an exam with NO settings row is treated as "released, no lock" so existing
 * schools keep their current behaviour until they opt in (see ExamGateService).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_admit_card_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('exam_id')->constrained()->onDelete('cascade');

            // Release control
            $table->boolean('is_released')->default(false);
            $table->dateTime('release_from')->nullable();
            $table->dateTime('available_until')->nullable();

            // Fee-defaulter lock (configurable per exam)
            $table->enum('fee_lock_mode', ['off', 'soft', 'hard'])->default('off');
            $table->decimal('max_allowed_due', 12, 2)->nullable();

            // Layout / content config
            $table->text('instructions')->nullable();
            $table->string('reporting_time')->nullable();
            $table->string('exam_centre')->nullable();
            $table->boolean('show_photo')->default(true);
            $table->boolean('show_signature')->default(true);
            $table->string('principal_name')->nullable();
            $table->string('controller_name')->nullable();
            $table->string('hall_ticket_prefix')->nullable();

            $table->timestamps();

            $table->unique('exam_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_admit_card_settings');
    }
};

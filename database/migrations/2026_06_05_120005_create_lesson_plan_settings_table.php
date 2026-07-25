<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-school config: the toggleable HOD step, Friday-reminder schedule, and
 * submission deadline — all without code changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_plan_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->unique()->constrained()->cascadeOnDelete();

            // Schools without HODs leave this off → 2-step (teacher → principal) flow.
            $table->boolean('hod_step_enabled')->default(false);

            $table->boolean('reminder_enabled')->default(true);
            $table->string('reminder_day')->default('friday');
            $table->string('reminder_time')->default('15:00');
            $table->string('submission_deadline_day')->default('sunday');
            $table->string('submission_deadline_time')->default('22:00');

            $table->boolean('allow_edit_after_submit')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_plan_settings');
    }
};

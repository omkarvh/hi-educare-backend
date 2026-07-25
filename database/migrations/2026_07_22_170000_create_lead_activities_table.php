<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lead Management (Phase 1) — the unified activity timeline.
 *
 * One row = one interaction on a lead (note / call / whatsapp / visit /
 * stage change / follow-up task / entrance / counselling / document / system).
 * Supersedes the thin `enquiry_follow_ups` table (its rows are copied in by the
 * companion data migration). `due_at`/`completed_at` model follow-up TASKS,
 * which drive the reminder cron + staff SLA in a later phase.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('admission_enquiry_id')->constrained('admission_enquiries')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->enum('type', [
                'note', 'call', 'whatsapp', 'sms', 'email', 'visit',
                'stage_change', 'follow_up', 'entrance', 'counselling', 'document', 'system',
            ])->default('note');
            $table->enum('direction', ['in', 'out'])->nullable();
            $table->string('subject')->nullable();
            $table->text('body')->nullable();
            $table->string('outcome')->nullable();

            $table->timestamp('due_at')->nullable();        // follow-up task due date
            $table->timestamp('completed_at')->nullable();  // when the task/interaction happened
            $table->json('meta')->nullable();               // structured extras (counselling recommendation, etc.)

            $table->timestamps();

            $table->index(['admission_enquiry_id', 'created_at']);
            $table->index(['school_id', 'due_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_activities');
    }
};

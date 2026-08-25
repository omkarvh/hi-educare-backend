<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback & Surveys — P2 (Triage / feedback management).
 *
 * feedback_actions — a piece of feedback someone has decided to act on. It can be
 * tied to a specific response (a parent's complaint) OR stand alone as a theme
 * ("several parents mentioned the canteen"), which is why survey_id and
 * response_id are both nullable. school_id makes the triage board tenant-scoped
 * (App\Traits\BelongsToSchool), independent of any one survey.
 *
 * status/priority are plain strings cast to PHP enums at the model layer — never
 * DB enums — so adding a value is a one-line code change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('survey_id')->nullable()->constrained('surveys')->nullOnDelete();
            $table->foreignId('response_id')->nullable()->constrained('survey_responses')->nullOnDelete();

            $table->string('title');                 // short summary for the board
            $table->string('status', 20)->default('new');     // FeedbackStatus enum
            $table->string('priority', 20)->default('normal'); // FeedbackPriority enum
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('tags')->nullable();
            $table->text('internal_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'assigned_to']);
            $table->index(['survey_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_actions');
    }
};

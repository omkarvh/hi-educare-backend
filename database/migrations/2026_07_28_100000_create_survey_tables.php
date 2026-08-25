<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Feedback & Surveys — P0 engine.
 *
 * One flexible survey engine: a poll is a one-question survey, a feedback form is
 * a survey with rating questions (+ recurrence, wired in P3). Classification
 * columns (kind, status, audience_type, question type) are plain strings cast to
 * PHP enums at the model layer — never DB enums — so adding a value is a one-line
 * code change, never a migration on these tables.
 *
 *   surveys             — the definition. BelongsToSchool + academic_session_id.
 *                         is_anonymous decides ONLY whether a response links back
 *                         to a respondent; it locks once the first response lands.
 *   survey_questions    — ordered questions; options/settings in JSON.
 *   survey_targets      — polymorphic internal audience (Role/Class/Section/User).
 *   survey_invitations  — one per targeted user (+ unique token, reused as the
 *                         public link in P3). Dedupe + delivery tracking.
 *   survey_responses    — one submission. respondent_id is NULL when anonymous or
 *                         public; invitation_id is left NULL for anonymous surveys
 *                         so answers can never be joined back to a person.
 *   survey_answers      — ONE ROW PER ANSWER. This normalisation is the analytics
 *                         backbone (avg rating per question, distributions, trends).
 *
 * Deferred to later phases (not in this migration): survey_report_snapshots (P1),
 * feedback_actions (P2), recurrence cycle plumbing (P3).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('academic_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('kind')->default('survey');            // SurveyKind enum
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('cover_image')->nullable();

            $table->boolean('is_anonymous')->default(false);      // locked once a response exists
            $table->string('status')->default('draft');           // SurveyStatus enum
            $table->string('audience_type')->default('internal'); // AudienceType enum

            $table->timestamp('opens_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->boolean('allow_resubmit')->default(false);

            $table->string('report_visibility')->default('private'); // private|respondents|public
            $table->json('settings')->nullable();   // thank-you msg, show-progress, one-per-device…
            $table->json('recurrence')->nullable();  // null in P0; {freq, anchor, next_run_at} in P3

            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'academic_session_id', 'kind'], 'surveys_scope_idx');
        });

        Schema::create('survey_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained('surveys')->cascadeOnDelete();
            $table->unsignedInteger('order')->default(0);
            $table->string('type')->default('single_choice');   // QuestionType enum
            $table->string('prompt', 1000);
            $table->string('help_text', 1000)->nullable();
            $table->boolean('is_required')->default(false);
            $table->json('options')->nullable();  // choices, scale min/max + labels
            $table->json('settings')->nullable();
            $table->timestamps();

            $table->index(['survey_id', 'order']);
        });

        Schema::create('survey_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained('surveys')->cascadeOnDelete();
            // Polymorphic: Spatie Role, SchoolClass, Section, or User.
            $table->string('targetable_type');
            $table->unsignedBigInteger('targetable_id');
            $table->timestamps();

            $table->index(['survey_id']);
            $table->index(['targetable_type', 'targetable_id']);
        });

        Schema::create('survey_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained('surveys')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email')->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('token', 40)->unique();      // link + dedupe; reused as public link in P3
            $table->string('cycle_key', 40)->nullable(); // recurrence bucket (P3); null = one-off
            $table->string('channel', 20)->nullable();   // app|email|sms|link (delivery record)
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['survey_id', 'user_id']);
            $table->index(['survey_id', 'responded_at']);
        });

        Schema::create('survey_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survey_id')->constrained('surveys')->cascadeOnDelete();
            // NULL for anonymous surveys so answers cannot be joined back to a person.
            $table->foreignId('invitation_id')->nullable()->constrained('survey_invitations')->nullOnDelete();
            $table->foreignId('respondent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cycle_key', 40)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->json('meta')->nullable();   // device hash, locale — never raw IP
            $table->timestamps();

            $table->index(['survey_id', 'submitted_at']);
            $table->index(['survey_id', 'respondent_id']);
        });

        Schema::create('survey_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('response_id')->constrained('survey_responses')->cascadeOnDelete();
            $table->foreignId('question_id')->constrained('survey_questions')->cascadeOnDelete();
            $table->integer('rating_value')->nullable();
            $table->json('option_ids')->nullable();
            $table->text('text_value')->nullable();
            $table->date('date_value')->nullable();
            $table->timestamps();

            $table->index(['question_id']);
            $table->index(['response_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_answers');
        Schema::dropIfExists('survey_responses');
        Schema::dropIfExists('survey_invitations');
        Schema::dropIfExists('survey_targets');
        Schema::dropIfExists('survey_questions');
        Schema::dropIfExists('surveys');
    }
};

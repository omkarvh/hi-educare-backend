<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Continuous Assessment — one concrete dated sitting of an assessment.
 *
 * This table is the SINGLE source of truth for publish/visibility state.
 * Results never carry their own status; a result is visible to parents iff
 * its occurrence is `published`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_occurrences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();

            $table->date('scheduled_date');
            $table->string('status')->default('scheduled'); // OccurrenceStatus enum
            $table->timestamp('published_at')->nullable();
            $table->date('next_date')->nullable();           // recurring only: when the next sitting auto-generates

            $table->json('meta')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['school_id', 'assessment_id', 'scheduled_date'], 'assess_occ_assessment_date_idx');
            $table->index(['school_id', 'status', 'scheduled_date'], 'assess_occ_status_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_occurrences');
    }
};

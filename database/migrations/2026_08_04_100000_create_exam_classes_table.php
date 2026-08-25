<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Declared class scope for an offline exam ("which classes sit this exam").
 *
 * Until now scope was never declared — it was INFERRED from whether someone
 * happened to create an ExamSchedule / ExamMarkDistribution row for a class.
 * That is why every class shows in every exam dropdown, and why an exam with
 * marks configured but no dates is invisible in the parent app while one with
 * dates but no marks appears: nobody designed those rules, they fell out of the
 * queries.
 *
 * DELIBERATELY NOT BACKFILLED. The table ships empty and the rule is:
 *
 *   no rows for an exam  =  applies to ALL classes  (exactly today's behaviour)
 *   rows for an exam     =  applies to those classes only
 *
 * So on the day this migration runs, nothing changes anywhere — every existing
 * exam has zero rows and therefore stays school-wide. Schools opt in per exam,
 * whenever they get to it. Backfilling from existing schedule/distribution rows
 * would have been the *riskier* option: it would retroactively lock each exam to
 * whichever classes were already configured, silently hiding the half-configured
 * ones from the very dropdowns an admin needs to finish the job.
 *
 * No `school_id` column: scope rows hang off an exam, and Exam is BelongsToSchool,
 * so tenancy is inherited. Writes still filter submitted class ids through the
 * school-scoped SchoolClass query (see ExamController) so a forged id from another
 * school drops out rather than being synced.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->timestamps();

            // One row per exam-class pair; sync() relies on this to stay idempotent.
            $table->unique(['exam_id', 'school_class_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_classes');
    }
};

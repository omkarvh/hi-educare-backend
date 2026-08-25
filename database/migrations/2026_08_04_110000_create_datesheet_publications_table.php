<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Datesheet publications — the record that an exam's datesheet was RELEASED.
 *
 * The datesheet itself is derived: it is just `ExamSchedule` (date/time/room per
 * exam-subject-class) laid out as a grid, so there is no second copy of the
 * timetable to keep in sync. What is NOT derivable is the publish *event* — when
 * it went out, who released it, which rendered PDF parents actually received, and
 * whether they have already been told. That is this table.
 *
 * `school_class_id` semantics:
 *   - a class id → the datesheet for that class alone (what a parent sees)
 *   - NULL       → one combined datesheet covering every class in the exam's
 *                  scope, i.e. the single sheet that goes on the notice board
 *
 * A parent lookup prefers the row for their own class and falls back to the
 * combined row, so a school can publish either way (or both).
 *
 * `revision` + `notified_at` exist because publishing twice is normal — exam
 * dates move. The first publish notifies; a re-publish bumps the revision and
 * notifies again only when the admin asks for it, so a typo fix does not spam
 * every parent in the school.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('datesheet_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->cascadeOnDelete();

            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('pdf_path')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('revision')->default(1);
            $table->timestamp('notified_at')->nullable();

            $table->timestamps();

            // Lookup is always "this exam, this class (or the combined row)".
            // Not a UNIQUE: MySQL permits duplicate NULLs, so it would not
            // constrain the combined row anyway — the service does the
            // updateOrCreate, which is what actually keeps this one-per-scope.
            $table->index(['exam_id', 'school_class_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('datesheet_publications');
    }
};

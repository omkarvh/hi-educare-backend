<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-student withholding for a specific exam — overrides the class/section
 * level release. Lets a school block an individual student's admit card and/or
 * result for fee dues, disciplinary reasons, etc.
 *
 * An active hold = a row with released_at IS NULL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_student_holds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('exam_id')->constrained()->onDelete('cascade');
            $table->foreignId('student_id')->constrained()->onDelete('cascade');

            $table->enum('scope', ['admit_card', 'result', 'both'])->default('both');
            $table->string('reason')->nullable();
            $table->foreignId('held_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('released_at')->nullable();
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['exam_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_student_holds');
    }
};

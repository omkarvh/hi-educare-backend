<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('student_report_remarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_session_id')->constrained('academic_sessions')->cascadeOnDelete();

            // Null exam_id means it's a general/session-level remark
            $table->foreignId('exam_id')->nullable()->constrained('exams')->nullOnDelete();

            // Type of remark (class_teacher, principal, parent, etc)
            $table->string('remark_type', 50)->default('class_teacher');
            $table->text('remark')->nullable();

            $table->timestamps();

            // A student can only have one specific type of remark per exam/session combo
            $table->unique(
                ['student_id', 'academic_session_id', 'exam_id', 'remark_type'],
                'student_remark_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_report_remarks');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_cocurricular_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('student_id')->constrained()->onDelete('cascade');
            $table->foreignId('academic_session_id')->constrained()->onDelete('cascade');
            $table->foreignId('cocurricular_area_id')->constrained()->onDelete('cascade');
            $table->string('grade'); // Stores the grade, e.g., "A+", "B", "Good"
            $table->text('remarks')->nullable();
            $table->timestamps();

            // Ensure a student has only one grade per area per session
            $table->unique(['student_id', 'academic_session_id', 'cocurricular_area_id'], 'student_cocurricular_grade_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_cocurricular_grades');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_exam_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('online_exam_id')->constrained()->onDelete('cascade');
            $table->foreignId('student_id')->constrained()->onDelete('cascade');
            $table->timestamp('attempt_started_at')->nullable();
            $table->timestamp('attempt_ended_at')->nullable();
            $table->integer('score')->nullable();
            $table->enum('status', ['in-progress', 'completed'])->default('in-progress');
            $table->timestamps();

            $table->unique(['online_exam_id', 'student_id']); // Student can only attempt an exam once
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_exam_attempts');
    }
};
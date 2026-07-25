<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('online_exam_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('online_exam_id')->constrained()->onDelete('cascade');
            $table->foreignId('question_bank_id')->constrained()->onDelete('cascade');
            // No timestamps needed for a simple pivot
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_exam_questions');
    }
};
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
        Schema::create('ptm_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ptm_meeting_id')->constrained('ptm_meetings')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            // Parent/guardian portal user who authored the feedback.
            $table->foreignId('submitted_by_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('comments')->nullable();

            $table->timestamps();

            $table->index(['ptm_meeting_id', 'student_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ptm_feedback');
    }
};

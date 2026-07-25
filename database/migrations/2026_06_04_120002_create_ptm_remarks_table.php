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
        Schema::create('ptm_remarks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ptm_meeting_id')->constrained('ptm_meetings')->cascadeOnDelete();
            $table->foreignId('ptm_invitation_id')->nullable()->constrained('ptm_invitations')->nullOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->foreignId('academic_session_id')->nullable()->constrained()->nullOnDelete();

            $table->text('performance_remark')->nullable();
            $table->text('attendance_remark')->nullable();
            $table->text('behaviour_remark')->nullable();
            $table->unsignedTinyInteger('overall_rating')->nullable();
            $table->boolean('visible_to_parent')->default(true);

            $table->timestamps();

            $table->index(['ptm_meeting_id', 'student_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ptm_remarks');
    }
};

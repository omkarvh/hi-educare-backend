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
        Schema::create('ptm_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ptm_meeting_id')->constrained('ptm_meetings')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();

            // Snapshot of the guardian phone at invite time (the meeting roster).
            $table->string('guardian_phone')->nullable();

            // Optional per-student appointment slot (slot booking).
            $table->time('slot_time')->nullable();

            $table->timestamp('notified_at')->nullable();
            $table->string('notification_status')->nullable();

            $table->enum('attendance_status', ['pending', 'present', 'absent', 'rescheduled'])
                ->default('pending');
            $table->timestamp('checked_in_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('staff')->nullOnDelete();

            $table->timestamps();

            $table->unique(['ptm_meeting_id', 'student_id']);
            $table->index(['school_id', 'attendance_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ptm_invitations');
    }
};

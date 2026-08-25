<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-school Engagement auto-send config — one row per school (same shape as
 * GatePassSetting / QrAttendanceSetting). Which birthday/festival designs to
 * send, whether each is enabled, and the daily send time (in the school's own
 * timezone). Nullable design FKs null-out if a design is deleted, disabling the
 * auto-send fail-safe rather than erroring.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engagement_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->unique()->constrained()->cascadeOnDelete();

            $table->boolean('birthday_students_enabled')->default(false);
            $table->boolean('birthday_staff_enabled')->default(false);
            $table->foreignId('birthday_student_certificate_id')->nullable()->constrained('certificates')->nullOnDelete();
            $table->foreignId('birthday_staff_certificate_id')->nullable()->constrained('certificates')->nullOnDelete();

            $table->boolean('festivals_enabled')->default(false);
            $table->foreignId('festival_certificate_id')->nullable()->constrained('certificates')->nullOnDelete();

            // Daily send time in the school's timezone (HH:MM). The per-school
            // scheduler fires when "now" in that tz matches this.
            $table->string('send_time', 5)->default('09:00');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engagement_settings');
    }
};

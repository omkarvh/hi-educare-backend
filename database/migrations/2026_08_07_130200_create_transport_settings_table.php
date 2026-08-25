<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-school transport/driver-app configuration.
 *
 * Follows the existing per-module settings convention (QrAttendanceSetting,
 * GatePassSetting, LessonPlanSetting) rather than the global `settings` table,
 * which is superadmin-wide and not tenant-scoped.
 *
 * driver_app_mode is the important one (docs/driver-app-overhaul-plan.md §2.1):
 * it defaults to `simple` so that every existing school keeps the single
 * Start/Stop screen its drivers already know, while the richer trip and
 * boarding records still accumulate server-side.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->unique()->constrained()->cascadeOnDelete();

            // simple | standard | full
            $table->string('driver_app_mode', 20)->default('simple');

            // Keeps pre-P1 app builds (school email + vehicle number + vehicle
            // password) working. Default TRUE so an upgrade never locks out a
            // driver who has not updated the app yet; turn it off per school once
            // every driver is enrolled, then it can be removed entirely.
            $table->boolean('legacy_driver_login')->default(true);

            // Privacy toggles (§8). Default on: a driver who cannot see a face or
            // ring a guardian is worse at the job, so schools opt OUT.
            $table->boolean('driver_can_view_student_photo')->default(true);
            $table->boolean('driver_can_view_guardian_phone')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_settings');
    }
};

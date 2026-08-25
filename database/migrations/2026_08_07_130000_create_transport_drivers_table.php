<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Driver identity.
 *
 * Until now a "driver" was two nullable strings on the vehicle row
 * (vehicles.driver_name / driver_phone) plus ONE password per vehicle. That
 * meant two drivers on one bus shared a login, a driver who swapped buses got a
 * different login, and a driver who left kept access until somebody remembered
 * to rotate the vehicle's password.
 *
 * Credentials now belong to the person. See docs/driver-app-overhaul-plan.md §3.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            // Optional links to an identity the school may ALREADY maintain.
            // Both nullable: most drivers are neither payroll staff nor campus
            // workers, and forcing an HR record first would block onboarding.
            $table->unsignedBigInteger('staff_id')->nullable()->index();
            $table->unsignedBigInteger('campus_worker_id')->nullable()->index();

            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('alt_phone', 30)->nullable();
            $table->string('photo_path')->nullable();

            // GLOBALLY unique — that is the whole point. Because the code alone
            // identifies the tenant, the driver never has to type (or be told)
            // the school's email address, which is also its admin login.
            $table->string('login_code', 20)->unique();

            // Short numeric PIN, bcrypt-hashed like every other credential here.
            $table->string('pin')->nullable();

            $table->string('licence_number', 60)->nullable();
            $table->date('licence_expiry')->nullable();
            $table->string('blood_group', 10)->nullable();
            $table->text('address')->nullable();
            $table->string('emergency_contact', 120)->nullable();

            $table->string('status', 20)->default('active'); // active|suspended|left
            $table->date('joined_on')->nullable();
            $table->date('left_on')->nullable();

            // Single-use QR/link enrolment: admin shows it, driver scans it, the
            // app trades it for a token and the driver picks their own PIN. No
            // credential is ever spoken aloud or written on a board.
            $table->string('enrolment_token', 64)->nullable()->unique();
            $table->timestamp('enrolment_token_expires_at')->nullable();

            // Per-driver override of the school's driver_app_mode (§2.1).
            // NULL = inherit the school setting.
            $table->string('app_mode', 20)->nullable();

            $table->timestamp('last_login_at')->nullable();
            $table->text('note')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_drivers');
    }
};

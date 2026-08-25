<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gate Pass module — see docs/gate-pass-module-plan.md (P0).
 *
 * A gate pass authorises a *non-routine* crossing of the school gate: a student leaving
 * mid-day, or a staff member stepping out during working hours. Visitor passes are NOT
 * here — those already live on visitor_logs.
 *
 * Four tables:
 *   gate_pass_reasons   per-school lookup (Sick, Parent pickup, Official duty, …)
 *   gate_pass_settings  one row per school (approval / consent / attendance policy)
 *   gate_passes         the pass itself, with its full lifecycle
 *   gate_pass_events    append-only forensic trail — never edited, never deleted
 *
 * Status/type columns are plain strings (not MySQL enums) so the lifecycle can grow
 * without an ALTER; the allowed values live as constants on the models.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gate_pass_reasons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('applies_to', 10)->default('student');   // student | staff | both
            // none | half_day | absent | keep_present — what leaving for this reason does
            // to the day's attendance. "keep_present" is for school events / official duty.
            $table->string('default_attendance_effect', 16)->default('half_day');
            $table->boolean('requires_approval')->default(true);
            $table->boolean('requires_parent_consent')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['school_id', 'applies_to', 'is_active']);
        });

        Schema::create('gate_pass_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            // Office-issued passes auto-approve by default: the receptionist issuing the
            // pass *is* the authority in most schools. Schools wanting a second signature
            // turn this on.
            $table->boolean('require_approval_student')->default(false);
            $table->boolean('require_approval_staff')->default(true);

            // none | otp | app | either — how the parent confirms a student may leave.
            $table->string('parent_consent_mode', 10)->default('otp');
            $table->boolean('require_escort_photo')->default(false);
            $table->boolean('require_escort_id')->default(false);

            // A student leaving before absent_before_time is marked Absent; before
            // half_day_cutoff_time, Half Day; after it, left as-is.
            $table->time('absent_before_time')->default('10:00:00');
            $table->time('half_day_cutoff_time')->default('12:30:00');

            $table->unsignedInteger('pass_validity_minutes')->default(120);
            $table->json('allowed_gates')->nullable();

            $table->boolean('enable_staff_passes')->default(true);
            $table->boolean('enable_qr_verify')->default(true);
            $table->boolean('notify_parent_on_approve')->default(true);
            $table->boolean('notify_parent_on_exit')->default(true);

            $table->timestamps();

            $table->unique('school_id');
        });

        Schema::create('gate_passes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('pass_no', 40);

            // student_exit | staff_short_leave | staff_out_duty
            $table->string('pass_type', 24)->default('student_exit');

            // Exactly one of these is set, decided by pass_type.
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('staff_id')->nullable()->constrained('staff')->nullOnDelete();

            // Denormalised at issue time so the register still reads correctly after a
            // promotion or section change.
            $table->foreignId('school_class_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('section_id')->nullable()->constrained()->nullOnDelete();

            $table->foreignId('reason_id')->nullable()->constrained('gate_pass_reasons')->nullOnDelete();
            $table->string('reason_text')->nullable();

            $table->string('source', 16)->default('office');        // office | staff_app | parent_app
            $table->foreignId('requested_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('requested_at')->nullable();

            $table->timestamp('exit_expected_at')->nullable();
            $table->boolean('is_return_expected')->default(false);
            $table->timestamp('return_expected_at')->nullable();

            // pending | approved | rejected | cancelled | out | returned | expired
            $table->string('status', 12)->default('pending');
            $table->foreignId('approved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('rejection_reason')->nullable();

            // Who is collecting the child. This block is the actual evidence of handover.
            $table->string('escort_name')->nullable();
            $table->string('escort_relation', 60)->nullable();
            $table->string('escort_phone', 20)->nullable();
            $table->string('escort_id_proof')->nullable();
            $table->string('escort_photo')->nullable();
            $table->foreignId('escort_verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();

            // Parent consent.
            $table->string('consent_mode', 10)->nullable();         // none | otp | app | in_person
            $table->timestamp('consent_at')->nullable();
            $table->foreignId('consent_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('consent_phone', 20)->nullable();

            // Gate crossing.
            $table->timestamp('gate_out_at')->nullable();
            $table->foreignId('gate_out_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('gate_in_at')->nullable();
            $table->foreignId('gate_in_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('gate_name', 60)->nullable();

            // Attendance write-back. attendance_applied makes the write idempotent so a
            // double scan cannot double-apply.
            $table->string('attendance_effect', 16)->default('none');
            $table->boolean('attendance_applied')->default(false);

            $table->char('verify_token', 32)->nullable()->unique();
            $table->text('notes')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'pass_no']);
            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'exit_expected_at']);
            $table->index(['student_id', 'exit_expected_at']);
            $table->index(['staff_id', 'exit_expected_at']);
        });

        Schema::create('gate_pass_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('gate_pass_id')->constrained()->cascadeOnDelete();

            // created | approved | rejected | consent_requested | consent_granted |
            // scanned_out | scanned_in | manual_out | manual_in | cancelled | expired |
            // attendance_applied
            $table->string('event', 24);
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at')->nullable();

            // Forensic envelope: device uuid, ip, gps, gate name, scan mode, denial reason.
            $table->json('meta')->nullable();

            $table->timestamps();

            $table->index(['school_id', 'gate_pass_id']);
            $table->index(['school_id', 'event']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gate_pass_events');
        Schema::dropIfExists('gate_passes');
        Schema::dropIfExists('gate_pass_settings');
        Schema::dropIfExists('gate_pass_reasons');
    }
};

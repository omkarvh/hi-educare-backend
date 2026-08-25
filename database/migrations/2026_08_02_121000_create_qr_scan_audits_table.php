<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only evidence trail for the staff-app QR scanner (§4A.5 of
 * docs/qr-attendance-staff-app-scanner-plan.md).
 *
 * A QR attendance record can be produced as legal / safeguarding evidence, so every
 * scan decision — accepted AND denied — is captured here with who scanned, on what
 * device, from where. A denied off-campus or self-mark attempt is itself evidence, so
 * it is stored too (it never reaches student_attendances). This table is never edited
 * or deleted by the app; corrections go through the audited admin attendance screen.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_scan_audits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->index();
            $table->unsignedBigInteger('operator_id')->index();   // the user who scanned

            $table->string('target_type', 16)->nullable();        // student | staff
            $table->unsignedBigInteger('target_id')->nullable();

            $table->string('outcome', 16);                        // accepted | denied
            $table->string('reason', 40)->nullable();             // machine reason on denial
            $table->string('result', 24)->nullable();             // marked_in | marked_out | ...
            $table->string('scan_mode', 16)->nullable();          // gate | classroom

            // Forensic envelope (operator's device attestation).
            $table->string('device_uuid', 64)->nullable();
            $table->string('ip', 45)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->decimal('accuracy', 8, 2)->nullable();
            $table->boolean('is_mocked')->default(false);
            $table->timestamp('scanned_at')->nullable();          // client-claimed scan time

            $table->timestamp('created_at')->nullable()->index(); // server receive time

            $table->index(['school_id', 'created_at']);
            $table->index(['school_id', 'target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_scan_audits');
    }
};

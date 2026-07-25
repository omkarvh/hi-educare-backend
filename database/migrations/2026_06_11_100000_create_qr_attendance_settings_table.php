<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dedicated, isolated settings table for the QR Code / Barcode Attendance module.
 *
 * Kept separate from the `schools` table (where biometric/staff-attendance prefs live)
 * so the module stays self-contained and can later grow to one row per scan station
 * (gate, library, lab) without bloating `schools`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_attendance_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            // Auto-submit attendance on a successful scan vs. manual confirm.
            $table->boolean('auto_attendance')->default(false);

            // Which capture UIs are enabled: any of ["gun","camera"].
            $table->json('machine_types')->nullable();

            // Camera facing for the html5-qrcode scanner: environment (back) | user (front).
            $table->enum('camera_facing', ['environment', 'user'])->default('environment');

            // STRICT MODE: when true, reject plaintext codes and accept only signed SSQR1 tokens.
            // Per-school choice — schools that have reissued all ID cards can lock this on.
            $table->boolean('require_signed_token')->default(false);

            // Barcode/QR formats the scanner should attempt: e.g. ["QR_CODE","CODE_128"].
            $table->json('allowed_formats')->nullable();

            // Server + client debounce window to defeat accidental double scans (seconds).
            $table->unsignedInteger('scan_cooldown_seconds')->default(3);

            // Master on/off for the station.
            $table->boolean('enabled')->default(true);

            $table->timestamps();

            // One configuration row per school (Phase 1). Drop this unique when we
            // introduce multiple named stations.
            $table->unique('school_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_attendance_settings');
    }
};

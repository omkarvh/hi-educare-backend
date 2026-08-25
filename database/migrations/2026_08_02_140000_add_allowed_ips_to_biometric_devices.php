<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional per-device IP allowlist. The ADMS (iclock) protocol authenticates a
 * device only by its serial number, which is printed on the hardware — so a
 * known serial is enough to inject punches or read the command stream. Pinning a
 * device to the school's static public IP (or LAN range) closes that hole.
 *
 * Comma/space separated IPs or CIDRs (e.g. "203.0.113.9, 192.168.1.0/24").
 * Empty = no restriction (backward compatible).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biometric_devices', function (Blueprint $table) {
            $table->text('allowed_ips')->nullable()->after('serial_number');
        });
    }

    public function down(): void
    {
        Schema::table('biometric_devices', function (Blueprint $table) {
            $table->dropColumn('allowed_ips');
        });
    }
};

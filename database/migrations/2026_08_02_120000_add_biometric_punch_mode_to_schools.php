<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How a biometric punch's IN/OUT is decided, per school:
 *
 *   device  → trust the in/out the MACHINE sends (the operator picks Check-In /
 *             Check-Out on the device; ZK ATTLOG "status" / JSON PunchStatus).
 *   window  → classify by the school's biometric_punch_* time windows.
 *   auto    → smart first-punch-in / last-punch-out.
 *
 * NULL = legacy behaviour (window if the four punch windows are set, else auto),
 * so existing schools are completely unaffected until they choose a mode.
 *
 * Note: a per-DEVICE `direction` (in/out) still overrides this — an entry gate
 * set to "Check-IN only" is always IN regardless of the school mode.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->string('biometric_punch_mode', 10)->nullable()->after('biometric_punch_out_end');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('biometric_punch_mode');
        });
    }
};

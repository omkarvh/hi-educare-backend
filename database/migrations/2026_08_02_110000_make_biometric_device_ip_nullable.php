<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cloud-push (JSON webhook) and ADMS (iclock) devices connect to US over the
 * internet — they have no LAN IP for us to store. The original schema made
 * `ip_address` NOT NULL (it was written for agent/LAN devices only), so saving a
 * cloud device threw a 1048 "Column 'ip_address' cannot be null". Make it
 * nullable; agent devices still populate it as before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biometric_devices', function (Blueprint $table) {
            $table->string('ip_address')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Backfill nulls so the NOT NULL constraint can be re-applied cleanly.
        \Illuminate\Support\Facades\DB::table('biometric_devices')
            ->whereNull('ip_address')->update(['ip_address' => '']);

        Schema::table('biometric_devices', function (Blueprint $table) {
            $table->string('ip_address')->nullable(false)->change();
        });
    }
};

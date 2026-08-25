<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Retry tracking for device commands. A command fetched by a device (status
 * 'processing') that is never ACK'd — because the device rebooted or dropped
 * mid-apply — used to stay stuck forever. The requeue sweep now bumps `attempts`
 * and re-sends it, failing it after a few tries so enrollment never silently
 * hangs on "Queued".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biometric_commands', function (Blueprint $table) {
            $table->unsignedSmallInteger('attempts')->default(0)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('biometric_commands', function (Blueprint $table) {
            $table->dropColumn('attempts');
        });
    }
};

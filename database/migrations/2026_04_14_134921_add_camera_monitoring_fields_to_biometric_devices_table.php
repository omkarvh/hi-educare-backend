<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('biometric_devices', function (Blueprint $table) {
            $table->boolean('is_attendance')->default(true)->after('push_mode')->comment('Camera performs attendance duty');
            $table->boolean('is_monitoring')->default(false)->after('is_attendance')->comment('Camera performs monitoring/surveillance duty');
            $table->timestamp('last_heartbeat_at')->nullable()->after('last_synced_at')->comment('Last health heartbeat from Go orchestrator');
            $table->unsignedInteger('faces_loaded')->default(0)->after('last_heartbeat_at')->comment('Number of face vectors loaded in worker');
            $table->float('detection_fps')->nullable()->after('faces_loaded')->comment('Current detection processing FPS');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('biometric_devices', function (Blueprint $table) {
            $table->dropColumn([
                'is_attendance',
                'is_monitoring',
                'last_heartbeat_at',
                'faces_loaded',
                'detection_fps',
            ]);
        });
    }
};

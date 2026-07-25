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
            $table->string('stream_key')->nullable()->unique()->after('status')->comment('Unique key for IP Cameras to push RTMP stream');
            $table->string('rtmp_server_url')->nullable()->after('stream_key')->comment('Optional specific RTMP server URL for this camera');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('biometric_devices', function (Blueprint $table) {
            $table->dropColumn(['stream_key', 'rtmp_server_url']);
        });
    }
};

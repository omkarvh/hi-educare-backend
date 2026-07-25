<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add WhatsApp config to Schools table
        Schema::table('schools', function (Blueprint $table) {
            $table->boolean('whatsapp_enabled')->default(0)->after('sms_notifications_enabled');
            $table->text('whatsapp_config')->nullable()->after('whatsapp_enabled'); // JSON: {url, instance_id, token}
        });

        // 2. Add WhatsApp toggle to Notification Settings
        Schema::table('school_notification_settings', function (Blueprint $table) {
            $table->boolean('send_whatsapp')->default(0)->after('send_sms');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn(['whatsapp_enabled', 'whatsapp_config']);
        });
        Schema::table('school_notification_settings', function (Blueprint $table) {
            $table->dropColumn('send_whatsapp');
        });
    }
};
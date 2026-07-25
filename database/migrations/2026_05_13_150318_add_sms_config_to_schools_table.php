<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add school-level Custom SMS gateway columns.
     * Mirrors the whatsapp_enabled / whatsapp_config pattern.
     */
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->boolean('sms_enabled')->default(false)->after('sms_notifications_enabled');
            $table->text('sms_config')->nullable()->after('sms_enabled');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn(['sms_enabled', 'sms_config']);
        });
    }
};

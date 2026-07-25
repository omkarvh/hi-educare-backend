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
        Schema::table('notification_deliverability_logs', function (Blueprint $table) {
            $table->string('channel')->nullable()->after('recipient_email'); // mail, sms, whatsapp
            $table->string('subject')->nullable()->after('notification_class');
            $table->longText('message_content')->nullable()->after('subject');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notification_deliverability_logs', function (Blueprint $table) {
            $table->dropColumn(['channel', 'subject', 'message_content']);
        });
    }
};

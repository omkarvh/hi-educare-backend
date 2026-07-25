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
        Schema::table('schools', function (Blueprint $table) {
            // This adds the new column to your existing 'schools' table.
            // It defaults to 'false' (0) so existing schools will have SMS disabled by default.
            // `after('payment_mode')` is for organization, placing it next to related columns.
            $table->boolean('sms_notifications_enabled')->default(false)->after('payment_mode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            // This tells Laravel how to undo the migration if you ever need to roll back.
            $table->dropColumn('sms_notifications_enabled');
        });
    }
};
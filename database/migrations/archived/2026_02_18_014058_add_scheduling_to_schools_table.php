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
            $table->boolean('daily_summary_enabled')->default(false);
            $table->time('daily_summary_time')->default('08:00');
            $table->json('daily_summary_channels')->nullable(); // mail, sms, whatsapp

            $table->boolean('backup_enabled')->default(false);
            $table->time('backup_time')->default('02:00');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn([
                'daily_summary_enabled',
                'daily_summary_time',
                'daily_summary_channels',
                'backup_enabled',
                'backup_time'
            ]);
        });
    }
};

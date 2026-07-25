<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds a JSON column to store Facebook/Instagram OAuth tokens,
     * page IDs, and IG user IDs per school. Encrypted at application layer via $casts.
     */
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->json('social_media_config')->nullable()->after('telegram_chat_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('social_media_config');
        });
    }
};

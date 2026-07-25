<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->boolean('telegram_enabled')->default(false)->after('backup_time');
            $table->string('telegram_bot_token', 100)->nullable()->after('telegram_enabled');
            $table->string('telegram_chat_id', 50)->nullable()->after('telegram_bot_token');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn(['telegram_enabled', 'telegram_bot_token', 'telegram_chat_id']);
        });
    }
};

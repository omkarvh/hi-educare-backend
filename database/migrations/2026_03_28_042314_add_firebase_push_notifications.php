<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add FCM toggle to Schools table
        Schema::table('schools', function (Blueprint $table) {
            $table->boolean('fcm_enabled')->default(false)->after('whatsapp_config');
        });

        // 2. Add push toggle to school_notification_settings
        Schema::table('school_notification_settings', function (Blueprint $table) {
            $table->boolean('send_push')->default(false)->after('send_whatsapp');
        });

        // 3. Create FCM device tokens table
        Schema::create('fcm_device_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->text('token');
            $table->string('device_name')->nullable();
            $table->string('platform', 20)->default('android'); // android / ios
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            // Prevent duplicate tokens per user
            // Using a hash index since token is TEXT and can't be directly indexed
            $table->index(['user_id', 'school_id', 'is_active'], 'fcm_tokens_user_school_active');
        });

        // 4. Seed platform settings defaults (will not overwrite existing)
        \App\Models\Setting::firstOrCreate(['key' => 'fcm_platform_enabled'], ['value' => '0']);
        \App\Models\Setting::firstOrCreate(['key' => 'fcm_server_config'], ['value' => '']);
        \App\Models\Setting::firstOrCreate(['key' => 'fcm_app_config'], ['value' => '']);
    }

    public function down(): void
    {
        Schema::dropIfExists('fcm_device_tokens');

        Schema::table('school_notification_settings', function (Blueprint $table) {
            $table->dropColumn('send_push');
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('fcm_enabled');
        });

        \App\Models\Setting::whereIn('key', [
            'fcm_platform_enabled', 'fcm_server_config', 'fcm_app_config'
        ])->delete();
    }
};

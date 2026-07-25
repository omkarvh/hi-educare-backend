<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biometric_devices', function (Blueprint $table) {
            $table->string('api_token', 64)->nullable()->unique()->after('status');
            $table->enum('push_mode', ['agent', 'push'])->default('agent')->after('api_token');
        });
    }

    public function down(): void
    {
        Schema::table('biometric_devices', function (Blueprint $table) {
            $table->dropColumn(['api_token', 'push_mode']);
        });
    }
};

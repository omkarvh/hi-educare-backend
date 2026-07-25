<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('gateways', function (Blueprint $table) {
            // This boolean will mark the ONE gateway used for platform-level services (SMS, etc.)
            $table->boolean('is_platform_default')->default(false)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('gateways', function (Blueprint $table) {
            $table->dropColumn('is_platform_default');
        });
    }
};
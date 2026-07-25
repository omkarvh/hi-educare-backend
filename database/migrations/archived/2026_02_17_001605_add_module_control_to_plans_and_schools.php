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
        Schema::table('plans', function (Blueprint $table) {
            $table->json('features')->nullable()->after('description');
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->json('disabled_modules')->nullable()->after('dashboard_style');
        });

        // Also add module_key to master_menu_items
        Schema::table('master_menu_items', function (Blueprint $table) {
            $table->string('module_key')->nullable()->after('route');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('features');
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('disabled_modules');
        });

        Schema::table('master_menu_items', function (Blueprint $table) {
            $table->dropColumn('module_key');
        });
    }
};

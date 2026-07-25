<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Stores per-user personalization for the Executive Pro X dashboard:
     * { "hidden": ["fees", ...], "order": ["student_info", ...] }
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'dashboard_layout')) {
                $table->json('dashboard_layout')->nullable()->after('dashboard_usage');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'dashboard_layout')) {
                $table->dropColumn('dashboard_layout');
            }
        });
    }
};

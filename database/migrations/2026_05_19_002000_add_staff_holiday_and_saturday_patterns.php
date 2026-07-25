<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 3B: Staff vs Student Holidays + Saturday Pattern Support
     *
     * 1. Adds `applies_to` on events table so holidays can target:
     *    - 'all' (both students & staff off)
     *    - 'students_only' (students off, staff working — e.g. PTM day)
     *    - 'staff_only' (staff off, students may still attend)
     *
     * 2. Upgrades schools table: replaces simple weekly_off_days with a
     *    richer saturday_pattern for 1st/3rd, 2nd/4th, all, or none.
     */
    public function up(): void
    {
        // 1. Add applies_to column to events table
        Schema::table('events', function (Blueprint $table) {
            $table->string('applies_to', 20)->default('all')->after('type');
        });

        // 2. Add saturday_pattern to schools (e.g. 'all_off', 'none', '1st_3rd', '2nd_4th')
        Schema::table('schools', function (Blueprint $table) {
            $table->string('saturday_pattern', 20)->default('none')->after('weekly_off_days');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('applies_to');
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('saturday_pattern');
        });
    }
};

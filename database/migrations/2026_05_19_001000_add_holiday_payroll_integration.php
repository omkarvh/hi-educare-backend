<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phase 3: Holiday Calendar → Payroll Integration
     *
     * Adds weekly off configuration to schools and stores the working-day
     * breakdown (holidays, weekly offs, actual working days) on each payroll item
     * so the payslip can display an accurate attendance summary.
     */
    public function up(): void
    {
        // 1. School-level setting: which days of the week are off (default Sunday)
        Schema::table('schools', function (Blueprint $table) {
            $table->json('weekly_off_days')->nullable()->after('library_settings');
        });

        // 2. Payroll items: store the working-day breakdown for audit & display
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->unsignedSmallInteger('total_working_days')->nullable()->after('total_days_in_month');
            $table->unsignedSmallInteger('total_holidays')->default(0)->after('total_working_days');
            $table->unsignedSmallInteger('total_weekly_offs')->default(0)->after('total_holidays');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('weekly_off_days');
        });

        Schema::table('payroll_items', function (Blueprint $table) {
            $table->dropColumn(['total_working_days', 'total_holidays', 'total_weekly_offs']);
        });
    }
};

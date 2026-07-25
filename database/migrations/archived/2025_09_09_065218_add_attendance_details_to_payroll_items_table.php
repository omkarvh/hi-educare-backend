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
        Schema::table('payroll_items', function (Blueprint $table) {
        $table->integer('total_days_in_month')->after('basic_salary');
        $table->integer('days_worked')->after('total_days_in_month');
        $table->decimal('attendance_deduction', 10, 2)->default(0)->after('deductions');
        $table->date('payment_date')->nullable()->after('status');
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payroll_items', function (Blueprint $table) {
            //
        });
    }
};

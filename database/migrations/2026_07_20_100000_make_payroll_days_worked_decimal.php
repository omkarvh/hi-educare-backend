<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Half-day attendance is paid at 0.5 of a day, so payable days can be
     * fractional (e.g. 24.5). The column was an integer, which silently
     * truncated the half-day away and short-paid the staff member.
     */
    public function up(): void
    {
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->decimal('days_worked', 5, 2)->change();
        });
    }

    public function down(): void
    {
        Schema::table('payroll_items', function (Blueprint $table) {
            $table->integer('days_worked')->change();
        });
    }
};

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
        if (!Schema::hasColumn('student_fee_items', 'demand_date')) {
            Schema::table('student_fee_items', function (Blueprint $table) {
                $table->date('demand_date')->nullable()->after('due_date');
                $table->index('demand_date');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('student_fee_items', function (Blueprint $table) {
            $table->dropIndex(['demand_date']);
            $table->dropColumn('demand_date');
        });
    }
};

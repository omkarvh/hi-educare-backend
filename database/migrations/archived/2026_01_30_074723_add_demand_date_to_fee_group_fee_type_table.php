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
        Schema::table('fee_group_fee_type', function (Blueprint $table) {
            if (!Schema::hasColumn('fee_group_fee_type', 'demand_date')) {
                $table->date('demand_date')->nullable()->after('due_date');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fee_group_fee_type', function (Blueprint $table) {
            if (Schema::hasColumn('fee_group_fee_type', 'demand_date')) {
                $table->dropColumn('demand_date');
            }
        });
    }
};

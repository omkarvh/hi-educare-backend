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
        Schema::table('schools', function (Blueprint $table) {
            if (!Schema::hasColumn('schools', 'inventory_tax_name')) {
                $table->string('inventory_tax_name')->nullable()->default('GST')->after('attendance_method');
            }
            if (!Schema::hasColumn('schools', 'inventory_tax_id_name')) {
                $table->string('inventory_tax_id_name')->nullable()->default('GSTIN')->after('inventory_tax_name');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn(['inventory_tax_name', 'inventory_tax_id_name']);
        });
    }
};

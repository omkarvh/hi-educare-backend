<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the fee_receipt_config JSON column and a unique index
     * for receipt numbers scoped per school.
     */
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->json('fee_receipt_config')->nullable()->after('fee_receipt_template_id');
        });

        // Ensure receipt number uniqueness within a school
        Schema::table('fee_deposits', function (Blueprint $table) {
            $table->unique(['school_id', 'receipt_no'], 'fee_deposits_school_receipt_unique');
        });
    }

    public function down(): void
    {
        Schema::table('fee_deposits', function (Blueprint $table) {
            $table->dropUnique('fee_deposits_school_receipt_unique');
        });

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('fee_receipt_config');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add a separate fee-receipt template for the parent/student mobile app.
     *
     * The web panel prints a dual-copy (Office + Student) layout that is wrong
     * for a phone. When this is null, the mobile API falls back to the main
     * fee_receipt_template_id so existing schools keep working unchanged.
     */
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->unsignedBigInteger('mobile_fee_receipt_template_id')
                ->nullable()
                ->after('fee_receipt_template_id');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('mobile_fee_receipt_template_id');
        });
    }
};

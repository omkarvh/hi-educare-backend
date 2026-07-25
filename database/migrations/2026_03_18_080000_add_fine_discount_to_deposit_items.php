<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add fine_amount and discount_amount to deposit_items for audit trail.
     * These track what fine/discount was applied per-transaction.
     */
    public function up(): void
    {
        Schema::table('deposit_items', function (Blueprint $table) {
            $table->decimal('fine_amount', 10, 2)->default(0)->after('amount');
            $table->decimal('discount_amount', 10, 2)->default(0)->after('fine_amount');
        });
    }

    public function down(): void
    {
        Schema::table('deposit_items', function (Blueprint $table) {
            $table->dropColumn(['fine_amount', 'discount_amount']);
        });
    }
};

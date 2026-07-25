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
        Schema::table('subscription_orders', function (Blueprint $table) {
            // Rename columns to be generic
            if (Schema::hasColumn('subscription_orders', 'razorpay_order_id')) {
                $table->renameColumn('razorpay_order_id', 'provider_order_id');
            }
            if (Schema::hasColumn('subscription_orders', 'razorpay_payment_id')) {
                $table->renameColumn('razorpay_payment_id', 'provider_payment_id');
            }

            // Add new columns
            if (!Schema::hasColumn('subscription_orders', 'gateway_name')) {
                $table->string('gateway_name')->nullable()->after('plan_id');
            }
            if (!Schema::hasColumn('subscription_orders', 'billing_cycle')) {
                $table->enum('billing_cycle', ['monthly', 'yearly'])->default('monthly')->after('gateway_name');
            }
            if (!Schema::hasColumn('subscription_orders', 'payload')) {
                $table->json('payload')->nullable()->after('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscription_orders', function (Blueprint $table) {
            // Reverse renames
            if (Schema::hasColumn('subscription_orders', 'provider_order_id')) {
                $table->renameColumn('provider_order_id', 'razorpay_order_id');
            }
            if (Schema::hasColumn('subscription_orders', 'provider_payment_id')) {
                $table->renameColumn('provider_payment_id', 'razorpay_payment_id');
            }

            // Drop added columns
            $table->dropColumn(['gateway_name', 'billing_cycle', 'payload']);
        });
    }
};

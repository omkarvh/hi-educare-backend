<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Communication Wallet top-up orders — mirrors subscription_orders. A school buys
 * ₹ credit via the existing platform payment gateways; on confirmed payment the
 * order is marked `paid`, `credited_at` is stamped, and CommsWalletService credits
 * the wallet (single source of truth, idempotent on already-paid).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comms_topup_orders', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('school_id')
                ->constrained('schools')->cascadeOnDelete();

            $table->decimal('amount', 15, 2);
            $table->string('currency', 10)->default('INR');
            $table->string('gateway_name')->nullable();
            $table->string('provider_order_id')->nullable();
            $table->string('provider_payment_id')->nullable();

            // pending | paid | failed | pending_verification (manual proof)
            $table->string('status')->default('pending');

            $table->json('payload')->nullable();
            $table->timestamp('credited_at')->nullable();

            $table->timestamps();

            $table->index(['school_id', 'status']);
            $table->index('provider_order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comms_topup_orders');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Communication Wallet — per-school prepaid balance for the OPTIONAL platform
 * WhatsApp (Meta) / SMS (DLT) sending path. See docs/communication-wallet-plan.md.
 *
 * Entirely additive and opt-in: a school only spends from this wallet when it
 * ticks `use_platform_whatsapp` / `use_platform_sms` AND has balance. Schools that
 * keep their own gateways are never charged and never need a wallet row.
 *
 * This is intentionally SEPARATE from the student-fee wallet (wallet_transactions).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_comms_wallets', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('school_id')->unique()
                ->constrained('schools')->cascadeOnDelete();

            $table->decimal('balance', 15, 2)->default(0);
            $table->decimal('low_balance_threshold', 15, 2)->default(0);
            $table->boolean('auto_block')->default(true);

            // Per-channel opt-in to the platform gateway (debits this wallet).
            $table->boolean('use_platform_whatsapp')->default(false);
            $table->boolean('use_platform_sms')->default(false);

            // Wallet currency — defaults to platform currency_code at creation time.
            $table->string('currency', 10)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_comms_wallets');
    }
};

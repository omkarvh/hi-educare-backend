<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Communication Wallet ledger — the immutable source of truth for every balance
 * movement (top-up credit, per-message debit, refund-on-failure, manual
 * adjustment). The denormalised balance on school_comms_wallets is a cache of the
 * latest balance_after here.
 *
 * Idempotency: a per-message debit references the notification_deliverability_logs
 * row it paid for (reference_type='deliverability_log'), so a queue re-run can't
 * double-charge.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comms_credit_transactions', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('school_id')
                ->constrained('schools')->cascadeOnDelete();

            $table->enum('type', ['credit', 'debit', 'refund', 'adjustment']);
            $table->enum('channel', ['whatsapp', 'sms'])->nullable();
            $table->string('category', 30)->nullable();   // utility|marketing|authentication|transactional|promotional

            $table->decimal('amount', 15, 2);             // always positive; `type` gives direction
            $table->decimal('balance_after', 15, 2);

            // Polymorphic-ish reference to what caused the movement (topup order,
            // deliverability log, or null for manual). Kept as loose string/int so
            // it can point at any source table.
            $table->string('reference_type', 50)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();

            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['school_id', 'created_at']);
            // Fast idempotency lookup for per-message debits.
            $table->index(['reference_type', 'reference_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comms_credit_transactions');
    }
};

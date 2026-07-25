<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P4 delivery reconciliation:
 *  - notification_deliverability_logs.provider_message_id — the provider's
 *    handle for the send, matched against DLR (delivery report) webhooks;
 *    delivered_at records confirmed carrier delivery.
 *  - comms_credit_transactions.country — the destination country a debit was
 *    priced for (per-country margin analytics; nullable = default pricing).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_deliverability_logs', function (Blueprint $table): void {
            $table->string('provider_message_id', 191)->nullable()->after('reason')->index();
            $table->timestamp('delivered_at')->nullable()->after('provider_message_id');
        });

        Schema::table('comms_credit_transactions', function (Blueprint $table): void {
            $table->char('country', 2)->nullable()->after('category');
        });
    }

    public function down(): void
    {
        Schema::table('notification_deliverability_logs', function (Blueprint $table): void {
            $table->dropIndex(['provider_message_id']);
            $table->dropColumn(['provider_message_id', 'delivered_at']);
        });

        Schema::table('comms_credit_transactions', function (Blueprint $table): void {
            $table->dropColumn('country');
        });
    }
};

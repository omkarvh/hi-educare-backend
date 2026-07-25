<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stores the gateway checkout target for redirect / form-POST gateways so the
 * parent app's in-app checkout bridge can render it without re-creating the
 * order. Additive only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('online_payment_records', function (Blueprint $table) {
            if (!Schema::hasColumn('online_payment_records', 'checkout_url')) {
                $table->text('checkout_url')->nullable()->after('status');
            }
            if (!Schema::hasColumn('online_payment_records', 'checkout_params')) {
                $table->json('checkout_params')->nullable()->after('checkout_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('online_payment_records', function (Blueprint $table) {
            $table->dropColumn(['checkout_url', 'checkout_params']);
        });
    }
};

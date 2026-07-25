<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-destination-country pricing for the platform comms path (P3 of the SMS
 * gateway globalization). `country` is an ISO-3166 alpha-2 code; null keeps
 * the row as an any-destination rate, so every existing row keeps its meaning
 * and the resolver falls back country → any exactly as before this migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comms_rate_cards', function (Blueprint $table): void {
            $table->char('country', 2)->nullable()->after('category');
            $table->index(['channel', 'country', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('comms_rate_cards', function (Blueprint $table): void {
            $table->dropIndex(['channel', 'country', 'is_active']);
            $table->dropColumn('country');
        });
    }
};

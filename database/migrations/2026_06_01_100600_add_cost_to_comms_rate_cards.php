<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the platform's wholesale `cost` per message to each rate card so the
 * superadmin reconciliation view can show margin (rate − cost). Additive + nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comms_rate_cards', function (Blueprint $table): void {
            $table->decimal('cost', 10, 4)->nullable()->after('rate');
        });
    }

    public function down(): void
    {
        Schema::table('comms_rate_cards', function (Blueprint $table): void {
            $table->dropColumn('cost');
        });
    }
};

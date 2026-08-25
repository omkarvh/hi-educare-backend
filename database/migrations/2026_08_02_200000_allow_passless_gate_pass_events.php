<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Let a gate_pass_events row exist without a gate pass (P3).
 *
 * The most interesting thing a gate scanner ever records is a code it could NOT match:
 * a forged slip, a pass from another school, a screenshot of yesterday's QR. That attempt
 * is evidence and must be kept, but by definition it has no gate_pass_id to hang off.
 *
 * The FK stays (cascade on delete) — it simply becomes nullable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gate_pass_events', function (Blueprint $table) {
            $table->dropForeign(['gate_pass_id']);
        });

        Schema::table('gate_pass_events', function (Blueprint $table) {
            $table->unsignedBigInteger('gate_pass_id')->nullable()->change();
            $table->foreign('gate_pass_id')->references('id')->on('gate_passes')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        // Orphan rows would violate the restored NOT NULL, so clear them first.
        Schema::table('gate_pass_events', function (Blueprint $table) {
            $table->dropForeign(['gate_pass_id']);
        });

        \Illuminate\Support\Facades\DB::table('gate_pass_events')->whereNull('gate_pass_id')->delete();

        Schema::table('gate_pass_events', function (Blueprint $table) {
            $table->unsignedBigInteger('gate_pass_id')->nullable(false)->change();
            $table->foreign('gate_pass_id')->references('id')->on('gate_passes')->cascadeOnDelete();
        });
    }
};

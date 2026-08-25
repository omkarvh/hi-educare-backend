<?php

declare(strict_types=1);

use App\Services\GatePass\GatePassDefaultsService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Corrects the approval default on gate pass reasons.
 *
 * Whether an office-issued pass needs a second signature is a *school* policy — it lives
 * on gate_pass_settings.require_approval_student / _staff. Defaulting every reason to
 * requires_approval = true made that setting unreachable: the reason always won, so every
 * office-issued pass sat in Pending even for a school that wanted one-step issuing.
 *
 * The per-reason flag stays, but as an additive override ("this one reason always needs
 * the principal"), which is what the service now implements.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gate_pass_reasons', function (Blueprint $table) {
            $table->boolean('requires_approval')->default(false)->change();
        });

        // Reset the seeded defaults only. A school that deliberately ticked the box on a
        // reason of its own keeps that choice.
        DB::table('gate_pass_reasons')
            ->whereIn('name', array_column(GatePassDefaultsService::DEFAULT_REASONS, 0))
            ->update(['requires_approval' => false]);
    }

    public function down(): void
    {
        Schema::table('gate_pass_reasons', function (Blueprint $table) {
            $table->boolean('requires_approval')->default(true)->change();
        });
    }
};

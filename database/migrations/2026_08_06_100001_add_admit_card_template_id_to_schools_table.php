<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admit Card Designer, step 2 — the school-wide default design.
 *
 * Mirrors schools.fee_receipt_template_id: set it once under Settings and every
 * exam that hasn't picked its own design uses it. Deliberately NOT a foreign key
 * constraint on delete-cascade — a deleted design must leave the school pointing
 * at nothing so AdmitCardFallbackService re-provisions, rather than cascading a
 * delete into the settings row.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('schools', 'admit_card_template_id')) {
            return;
        }

        Schema::table('schools', function (Blueprint $table) {
            $table->unsignedBigInteger('admit_card_template_id')
                ->nullable()
                ->after('mobile_fee_receipt_template_id');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('schools', 'admit_card_template_id')) {
            return;
        }

        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn('admit_card_template_id');
        });
    }
};

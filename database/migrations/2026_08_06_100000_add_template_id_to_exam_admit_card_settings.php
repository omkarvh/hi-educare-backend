<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admit Card Designer, step 1 — let an exam choose its own design.
 *
 * Until now the admit card layout lived in three hard-coded Blade files, so
 * "put our affiliation number on the admit card" was a code change. The design
 * now comes from a `certificates` row (category = admit_card), exactly like the
 * fee receipt and the report card.
 *
 * Null means "use the school default" (schools.admit_card_template_id), which in
 * turn falls back to an auto-provisioned copy of the original design — so every
 * existing exam keeps printing what it printed yesterday.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('exam_admit_card_settings')
            || Schema::hasColumn('exam_admit_card_settings', 'template_id')) {
            return;
        }

        Schema::table('exam_admit_card_settings', function (Blueprint $table) {
            $table->foreignId('template_id')
                ->nullable()
                ->after('exam_id')
                ->constrained('certificates')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('exam_admit_card_settings')
            || !Schema::hasColumn('exam_admit_card_settings', 'template_id')) {
            return;
        }

        Schema::table('exam_admit_card_settings', function (Blueprint $table) {
            $table->dropForeign(['template_id']);
            $table->dropColumn('template_id');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only, idempotent depreciation ledger. One row per asset per period.
 * The UNIQUE(school_id, asset_id, period_end) key makes re-running a period a
 * no-op. `is_posted` / `journal_entry_id` are the (uncoupled) seam to the
 * future Tally double-entry GL — left as a plain nullable column on purpose.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_depreciation_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('asset_id')->constrained('assets')->onDelete('cascade');

            $table->date('period_start');
            $table->date('period_end');
            $table->string('financial_year', 9); // e.g. 2025-2026

            $table->enum('method', ['none', 'straight_line', 'declining_balance', 'wdv']);

            $table->decimal('opening_book_value', 14, 2);
            $table->decimal('depreciation_amount', 14, 2);
            $table->decimal('accumulated_depreciation', 14, 2);
            $table->decimal('closing_book_value', 14, 2);

            $table->enum('generated_by', ['system', 'manual'])->default('system');

            // GL seam (not wired yet — no FK to avoid coupling to accounting).
            $table->boolean('is_posted')->default(false);
            $table->unsignedBigInteger('journal_entry_id')->nullable();

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'asset_id', 'period_end'], 'asset_depr_unique_period');
            $table->index(['asset_id', 'period_end']);
            $table->index('financial_year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_depreciation_entries');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Field-layer tables for the Compliance & Governance module (Phase 0).
 *
 * Pack FIELD DEFINITIONS live in code (app/Services/Compliance/Packs/*) — the
 * source of truth. These two tables store only the per-school ACTIVATION and
 * overrides, so the product stays multi-country with no per-field / per-country
 * schema churn (see docs/compliance-module-plan.md §3.0).
 *
 *   school_pack_installs   — which Compliance Packs a school has installed.
 *   school_field_overrides — per-school show/hide/require/relabel of any field
 *                            (pack field OR existing core column, keyed by field key).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_pack_installs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('pack_key', 64);              // matches BasePack::key()
            $table->boolean('is_primary')->default(false); // the pack whose coreFieldToggles win
            $table->foreignId('installed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('installed_at')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'pack_key']);
            $table->index(['school_id', 'is_primary']);
        });

        Schema::create('school_field_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('applies_to', 16);            // student|staff|school
            $table->string('field_key', 100);            // pack field key OR core column name
            $table->boolean('visible')->nullable();      // null = use pack/default
            $table->boolean('required')->nullable();     // null = use pack/default
            $table->string('label_override')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'applies_to', 'field_key'], 'sfo_school_field_unique');
            $table->index(['school_id', 'applies_to']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_field_overrides');
        Schema::dropIfExists('school_pack_installs');
    }
};

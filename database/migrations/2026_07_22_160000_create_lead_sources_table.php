<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lead Management (Phase 0) — per-school lead source lookup.
 *
 * Replaces the brittle free-text `admission_enquiries.source` column with a
 * structured, per-school, reorderable source list. The legacy `source` string
 * is kept as a snapshot; new code reads/writes `admission_source_id`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('slug');
            // Coarse bucket for analytics roll-ups (cost-per-lead etc. later).
            $table->enum('category', [
                'walk_in', 'website', 'referral', 'sibling', 'social',
                'search', 'print', 'event', 'agent', 'other',
            ])->default('other');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['school_id', 'slug']);
            $table->index(['school_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_sources');
    }
};

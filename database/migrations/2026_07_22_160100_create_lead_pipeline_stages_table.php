<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lead Management (Phase 0) — configurable pipeline stages.
 *
 * Schools rename / reorder / add / remove stages freely, but each stage carries
 * a fixed system `kind` so the module knows what UI + logic to unlock on it
 * (documents panel, entrance-test panel, the Convert button on `won`, etc.).
 * Reporting and automation key off `kind`, never the (customisable) name.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_pipeline_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('slug');
            // System semantics — fixed vocabulary; the Convert action gates on `won`.
            $table->enum('kind', [
                'lead', 'contact', 'application', 'documents', 'entrance',
                'counselling', 'offer', 'won', 'lost',
            ])->default('lead');
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('color', 7)->nullable(); // hex, e.g. #4f46e5
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['school_id', 'slug']);
            $table->index(['school_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_pipeline_stages');
    }
};

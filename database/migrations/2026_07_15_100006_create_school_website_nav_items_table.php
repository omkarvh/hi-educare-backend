<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Custom navigation with parent/child dropdowns for the per-school website.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_website_nav_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()
                ->constrained('school_website_nav_items')->cascadeOnDelete();

            $table->string('label');
            // page|url|section_anchor
            $table->string('type', 20)->default('page');
            $table->string('target')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);

            $table->timestamps();

            $table->index(['school_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_website_nav_items');
    }
};

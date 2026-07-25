<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Global catalog of visual variants ("themes") available per section type.
 * NOT school-scoped — this is a shared, seeded catalog every school picks from.
 * (Distinct from the SaaS `landing_page_sections` table.)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_website_section_templates', function (Blueprint $table): void {
            $table->id();

            // hero_slider|about|stats|notices|events|gallery|features|cta|...
            $table->string('section_type', 40);
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('preview_image')->nullable();
            // Blade partial, e.g. school-website.v2.sections.hero_slider.style-1
            $table->string('blade_partial_path');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->index('section_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_website_section_templates');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ordered sections that compose a page. Each binds to a section_template
 * (visual variant) and carries its own content JSON + style overrides.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_website_sections', function (Blueprint $table): void {
            $table->id();
            // Denormalised school_id so BelongsToSchool scoping + public reads stay simple.
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();
            $table->foreignId('school_website_page_id')->constrained('school_website_pages')->cascadeOnDelete();
            $table->foreignId('section_template_id')->nullable()
                ->constrained('school_website_section_templates')->nullOnDelete();

            $table->string('section_type', 40);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);

            $table->json('content')->nullable();
            $table->json('style_overrides')->nullable();

            $table->timestamps();

            $table->index(['school_website_page_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_website_sections');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Multi-page support for the per-school website builder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_website_pages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->cascadeOnDelete();

            $table->string('title');
            $table->string('slug');
            // home|about|academics|facilities|gallery|contact|disclosure|admission|custom
            $table->string('type', 40)->default('custom');

            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);

            // Navigation
            $table->boolean('show_in_nav')->default(true);
            $table->string('nav_label')->nullable();

            // Per-page SEO overrides
            $table->string('seo_title')->nullable();
            $table->text('seo_description')->nullable();

            $table->timestamps();

            $table->unique(['school_id', 'slug']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_website_pages');
    }
};

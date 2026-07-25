<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_landing_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->unique()->constrained('schools')->cascadeOnDelete();
            $table->foreignId('landing_page_template_id')->nullable()->constrained('landing_page_templates')->nullOnDelete();
            $table->boolean('is_enabled')->default(false);

            // Color & Theme
            $table->json('color_scheme')->nullable();

            // Hero Section
            $table->string('hero_title')->nullable();
            $table->text('hero_subtitle')->nullable();
            $table->string('hero_image')->nullable();

            // About Section
            $table->text('about_content')->nullable();

            // Section Configuration
            $table->json('sections_order')->nullable();

            // Custom Styling
            $table->text('custom_css')->nullable();

            // Tracking & Scripts
            $table->text('header_scripts')->nullable();
            $table->text('footer_scripts')->nullable();

            // SEO
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keywords')->nullable();
            $table->string('og_image')->nullable();

            // Social Links
            $table->json('social_links')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_landing_configs');
    }
};

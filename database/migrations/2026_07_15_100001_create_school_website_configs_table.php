<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-school website builder configuration.
 *
 * Replaces the legacy `school_landing_configs` for the new section-builder CMS.
 * Deliberately prefixed `school_website_` to stay isolated from the SaaS
 * marketing site (`pages`, `landing_page_templates`, ...).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_website_configs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->unique()->constrained('schools')->cascadeOnDelete();

            $table->boolean('is_enabled')->default(false);

            // builder = section CMS (primary) | template = raw-HTML escape hatch
            $table->string('website_mode', 20)->default('builder');

            // Branding / theme
            $table->json('color_scheme')->nullable();
            $table->json('typography')->nullable();
            $table->string('favicon')->nullable();

            // Header / footer / social — structured config
            $table->json('header_config')->nullable();
            $table->json('footer_config')->nullable();
            $table->json('social_links')->nullable();

            // Global SEO defaults
            $table->json('seo_config')->nullable();

            // Custom code
            $table->text('custom_css')->nullable();
            $table->text('header_scripts')->nullable();
            $table->text('footer_scripts')->nullable();

            // Enquiry widget behaviour: off | inline | floating
            $table->string('enquiry_mode', 20)->default('floating');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_website_configs');
    }
};

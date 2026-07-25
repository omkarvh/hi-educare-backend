<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-school branding override surface (mobile apps white-label).
 *
 * A NULL `branding` means "inherit the platform default" — no backfill, no data
 * movement. The school's mobile app-logo override lives INSIDE this JSON as
 * `logo_override` (a storage path), kept separate from the existing web
 * `schools.logo` column on purpose: the mobile logo has a different size/aspect
 * profile than the web logo, so reusing one looks wrong on splash/AppBar.
 *
 * Shape (all keys optional — the BrandingService merges per-key over platform):
 *   { "app_name": "...", "logo_override": "branding/school_12/app_logo.png",
 *     "colors": { "primary": "#1A365D", "secondary": "#9B2C2C",
 *                 "tertiary": "#D4AF37", "accent": "#F37021" } }
 *
 * Reversible by dropColumn; touches nothing else. See docs/dynamic-branding-plan.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            if (!Schema::hasColumn('schools', 'branding')) {
                $table->json('branding')->nullable()->after('favicon');
            }
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            if (Schema::hasColumn('schools', 'branding')) {
                $table->dropColumn('branding');
            }
        });
    }
};

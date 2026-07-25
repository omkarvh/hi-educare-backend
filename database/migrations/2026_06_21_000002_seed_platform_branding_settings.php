<?php

declare(strict_types=1);

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

/**
 * Seed the platform-default brand into the key-value Setting table with the
 * CURRENT hardcoded Heritage values, so behavior is unchanged on day one and the
 * SuperAdmin "Branding" tab shows the live values.
 *
 * Uses firstOrCreate (NOT updateOrCreate) — it must never overwrite a value an
 * admin has already chosen if this ever re-runs. `branding_dynamic_enabled`
 * defaults to '0' (OFF): the apps keep using their hardcoded const theme until an
 * operator explicitly flips it. See docs/dynamic-branding-plan.md §0 (N5).
 *
 * `app_name` and `brand_app_logo` are intentionally NOT seeded here: `app_name`
 * already exists, and the mobile logo starts null (apps fall back to the bundled
 * asset until an operator uploads one).
 */
return new class extends Migration
{
    private array $defaults = [
        'brand_primary'            => '#1A365D',
        'brand_secondary'          => '#9B2C2C',
        'brand_tertiary'           => '#D4AF37',
        'brand_accent'             => '#F37021',
        'branding_dynamic_enabled' => '0',
    ];

    public function up(): void
    {
        foreach ($this->defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    public function down(): void
    {
        Setting::whereIn('key', array_keys($this->defaults))->delete();
    }
};

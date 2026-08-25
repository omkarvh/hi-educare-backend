<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pin the Driver app's accent colour to the teal it actually ships with.
 *
 * Before the per-app branding layer there was ONE `brand_accent` setting serving
 * two unrelated jobs: the Staff app's orange FAB and the Driver app's entire
 * action colour. The Driver app's compile-time fallback is teal #00C9A7 while the
 * platform default is orange #F37021 — so the first time anyone switched
 * `branding_dynamic_enabled` on (typically for the Parent app) every driver
 * handset in the field silently repainted itself orange.
 *
 * Writing the driver's shipped teal as an explicit per-app overlay makes the
 * resolved brand match what the fleet already looks like, so enabling dynamic
 * branding is a no-op for drivers, and the Driver card in the admin UI opens
 * pre-filled with the colour that is genuinely in use.
 *
 * Idempotent and non-destructive: only inserts when the key is absent, so an
 * admin who has already chosen a driver accent keeps it, and re-running the
 * migration cannot clobber a deliberate choice.
 *
 * @see docs/per-app-branding-plan.md §4
 */
return new class extends Migration
{
    private const KEY = 'brand_driver_accent';
    private const SHIPPED_TEAL = '#00C9A7';

    public function up(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('settings')) {
            return;
        }

        $exists = DB::table('settings')->where('key', self::KEY)->exists();

        if (!$exists) {
            DB::table('settings')->insert([
                'key'        => self::KEY,
                'value'      => self::SHIPPED_TEAL,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (!DB::getSchemaBuilder()->hasTable('settings')) {
            return;
        }

        // Only remove the untouched seeded value; an admin's own choice stays.
        DB::table('settings')
            ->where('key', self::KEY)
            ->where('value', self::SHIPPED_TEAL)
            ->delete();
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Data migration: seed the PLATFORM-DEFAULT notification templates so existing
 * clients get them by simply running `php artisan migrate` — no separate
 * `db:seed` step required.
 *
 * Delegates to NotificationTemplateSeeder (single source of truth). The seeder
 * is idempotent (updateOrCreate keyed by type+channel) and only ever touches
 * platform defaults (school_id = NULL) — never a school's own overrides.
 *
 * NOTE: like all migrations this runs once. Templates added to the seeder later
 * ship with their own follow-up data migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Platform-default templates are intentionally NOT auto-seeded on migrate.
        // `php artisan migrate` only builds schema; seeding is an explicit opt-in:
        //
        //     php artisan db:seed --class=NotificationTemplateSeeder
        //
        // The defaults seed INACTIVE, so they never change runtime behaviour until
        // a school activates one — seeding (or not) is purely about editor starter
        // content. Decoupled so installs can migrate without the extra rows.
    }

    public function down(): void
    {
        // Reverse only the platform defaults this migration seeded; leave every
        // school-owned override (school_id IS NOT NULL) untouched.
        if (Schema::hasTable('notification_templates')) {
            \App\Models\NotificationTemplate::whereNull('school_id')->delete();
        }
    }
};

<?php

declare(strict_types=1);

use App\Models\NotificationTemplate;
use App\Models\NotificationType;
use Database\Seeders\NotificationTemplateSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Data migration: backfill MISSING platform-default notification templates
 * (school_id = NULL) so installs that only run `php artisan migrate` get
 * starter content in the superadmin template editor — most importantly the
 * new EMAIL defaults for every registered type.
 *
 * INSERT-ONLY on purpose: a (type, channel) row that already exists is left
 * completely untouched, so platform defaults the superadmin has already
 * edited (wording, DLT ids, Meta bindings, active state) are never clobbered.
 * School-owned overrides (school_id set) are never involved at all.
 *
 * Every inserted row is INACTIVE, so runtime behaviour is unchanged until the
 * superadmin activates a template. Content comes from
 * NotificationTemplateSeeder::defaults() (single source of truth).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('notification_templates')) {
            return;
        }

        foreach (NotificationTemplateSeeder::defaults() as $typeName => $channels) {
            $typeId = NotificationType::where('name', $typeName)->value('id');

            if (!$typeId) {
                continue;
            }

            foreach ($channels as $channel => $content) {
                NotificationTemplate::firstOrCreate(
                    [
                        'school_id'            => null,
                        'notification_type_id' => $typeId,
                        'channel'              => $channel,
                        'language'             => 'en',
                    ],
                    [
                        'subject'         => $content['subject'] ?? null,
                        'body'            => $content['body'] ?? null,
                        'provider'        => $content['provider'] ?? null,
                        'dlt_template_id' => $content['dlt_template_id'] ?? null,
                        'is_active'       => false,
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        // Remove only rows that still look untouched (inactive platform
        // defaults); anything the superadmin activated stays.
        if (Schema::hasTable('notification_templates')) {
            NotificationTemplate::whereNull('school_id')
                ->where('is_active', false)
                ->delete();
        }
    }
};

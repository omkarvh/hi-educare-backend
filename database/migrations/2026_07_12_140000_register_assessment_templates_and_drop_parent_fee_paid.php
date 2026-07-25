<?php

declare(strict_types=1);

use App\Models\NotificationTemplate;
use App\Models\NotificationType;
use Database\Seeders\NotificationTemplateSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Two cleanups for the superadmin template editor:
 *
 * 1. Backfill (insert-only, same policy as 2026_07_12_130000) the platform
 *    defaults again so newly registered types — assessment_result_published —
 *    get their inactive starter templates. Existing rows are never touched.
 *
 * 2. Drop the dead `parent_fee_paid` notification type. It has NO notification
 *    class (its stub was removed long ago) and duplicates `fee_submission`,
 *    which handles the parent fee-payment alert. Every toggle it showed in the
 *    school matrix was a no-op. FKs cascade, so its per-school settings rows
 *    and any template rows are removed with it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notification_templates')) {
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

        if (Schema::hasTable('notification_types')) {
            NotificationType::where('name', 'parent_fee_paid')->delete();
        }
    }

    public function down(): void
    {
        // Restore the (inert) type definition; its settings/templates are gone.
        if (Schema::hasTable('notification_types')) {
            NotificationType::firstOrCreate(
                ['name' => 'parent_fee_paid'],
                [
                    'description' => 'Sent to parent when an online fee payment is successful.',
                    'icon'        => 'fas fa-credit-card',
                    'is_active'   => true,
                ]
            );
        }
    }
};

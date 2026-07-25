<?php

declare(strict_types=1);

use App\Models\NotificationTemplate;
use App\Models\NotificationType;
use Illuminate\Database\Migrations\Migration;

/**
 * Registers the `staff_birthday` notification type and its platform-default
 * templates (school_id = NULL). Templates seed INACTIVE — the notification class
 * carries hardcoded fallbacks, so behaviour is identical until a superadmin/school
 * activates or overrides a template. Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        $type = NotificationType::updateOrCreate(
            ['name' => 'staff_birthday'],
            [
                'description' => "Sent to staff members on their birthday.",
                'icon'        => 'fas fa-birthday-cake',
                'is_active'   => true,
            ]
        );

        $templates = [
            'sms' => [
                'body'     => 'Happy Birthday {{staff_name}}! 🎂 {{school_name}} wishes you a wonderful day!',
                'category' => 'transactional',
            ],
            'whatsapp' => [
                'provider' => 'sendwapi',
                'body'     => "🎂 *Happy Birthday!* 🥳\n\nDear {{staff_full_name}},\nOn behalf of *{{school_name}}*, we wish you a very Happy Birthday! 🎉\n\nMay this year bring lots of happiness and success.\n\nRegards,\n- *{{school_name}}*",
                'category' => 'utility',
            ],
            'push' => [
                'subject'  => '🎂 Happy Birthday!',
                'body'     => 'Wishing you a very Happy Birthday from {{school_short_name}}!',
                'category' => null,
            ],
        ];

        foreach ($templates as $channel => $content) {
            NotificationTemplate::updateOrCreate(
                [
                    'school_id'            => null,
                    'notification_type_id' => $type->id,
                    'channel'              => $channel,
                    'language'             => 'en',
                ],
                [
                    'subject'     => $content['subject'] ?? null,
                    'body'        => $content['body'] ?? null,
                    'provider'    => $content['provider'] ?? null,
                    'category'    => $content['category'] ?? null,
                    'is_active'   => false,
                ]
            );
        }
    }

    public function down(): void
    {
        if ($type = NotificationType::where('name', 'staff_birthday')->first()) {
            NotificationTemplate::where('notification_type_id', $type->id)->delete();
            $type->delete();
        }
    }
};

<?php

declare(strict_types=1);

use App\Models\NotificationTemplate;
use App\Models\NotificationType;
use Illuminate\Database\Migrations\Migration;

/**
 * Registers the `ptm_scheduled` notification type and its platform-default
 * templates (school_id = NULL). Templates seed INACTIVE — the notification class
 * carries hardcoded fallbacks, so behaviour is identical until a superadmin/school
 * activates or overrides a template. Categories drive Communication Wallet pricing
 * (whatsapp=utility, sms=transactional). Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        $type = NotificationType::updateOrCreate(
            ['name' => 'ptm_scheduled'],
            [
                'description' => 'Sent to guardians when a Parent–Teacher Meeting is scheduled.',
                'icon'        => 'fas fa-handshake',
                'is_active'   => true,
            ]
        );

        $templates = [
            'email' => [
                'subject'  => 'Parent–Teacher Meeting: {{meeting_title}}',
                'body'     => "Dear Parent/Guardian,\n\nYou are invited to a Parent–Teacher Meeting for {{student_full_name}}.\n\nMeeting: {{meeting_title}}\nDate: {{meeting_date}}\nTime: {{meeting_time}}\nVenue: {{venue}}\n\nWe look forward to meeting you.\n{{school_name}}",
                'category' => null,
            ],
            'sms' => [
                'body'     => "PTM: You are invited to '{{meeting_title}}' for {{student_name}} on {{meeting_date}} at {{meeting_time}}. {{venue}}. - {{school_short_name}}",
                'category' => 'transactional',
            ],
            'whatsapp' => [
                'provider' => 'sendwapi',
                'body'     => "🤝 *Parent–Teacher Meeting*\n\nDear Parent/Guardian,\nYou are invited to a PTM for *{{student_full_name}}*.\n\n📋 *Meeting:* {{meeting_title}}\n📅 *Date:* {{meeting_date}}\n⏰ *Time:* {{meeting_time}}\n📍 *Venue:* {{venue}}\n\nWe look forward to meeting you.\n- {{school_name}}",
                'category' => 'utility',
            ],
            'push' => [
                'subject'  => '🤝 Parent–Teacher Meeting',
                'body'     => '{{meeting_title}} on {{meeting_date}} at {{meeting_time}}.',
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
        if ($type = NotificationType::where('name', 'ptm_scheduled')->first()) {
            NotificationTemplate::where('notification_type_id', $type->id)->delete();
            $type->delete();
        }
    }
};

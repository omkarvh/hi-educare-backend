<?php

declare(strict_types=1);

use App\Models\NotificationTemplate;
use App\Models\NotificationType;
use Illuminate\Database\Migrations\Migration;

/**
 * Registers the `assessment_result_published` notification type and its
 * platform-default templates (school_id = NULL, seeded INACTIVE). Mirrors the
 * online_exam_publish wiring: schools opt in via notification settings, so
 * nothing is sent until a school enables it. Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        $type = NotificationType::updateOrCreate(
            ['name' => 'assessment_result_published'],
            [
                'description' => 'Sent to a parent/student when a continuous-assessment result is published.',
                'icon'        => 'fas fa-clipboard-check',
                'is_active'   => true,
            ]
        );

        $templates = [
            'sms' => [
                'body'     => '{{student_name}} scored {{result_text}} in {{assessment_title}} ({{subject}}). - {{school_short_name}}',
                'category' => 'transactional',
            ],
            'whatsapp' => [
                'provider' => 'sendwapi',
                'body'     => "📋 *Assessment Result*\n\nDear Parent,\n*{{student_name}}* scored *{{result_text}}* in *{{assessment_title}}* ({{subject}}).\n\nRegards,\n- *{{school_name}}*",
                'category' => 'utility',
            ],
            'push' => [
                'subject'  => '📋 Result Published',
                'body'     => '{{student_name}}: {{result_text}} in {{assessment_title}} ({{subject}}).',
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
                    'subject'   => $content['subject'] ?? null,
                    'body'      => $content['body'] ?? null,
                    'provider'  => $content['provider'] ?? null,
                    'category'  => $content['category'] ?? null,
                    'is_active' => false,
                ]
            );
        }
    }

    public function down(): void
    {
        if ($type = NotificationType::where('name', 'assessment_result_published')->first()) {
            NotificationTemplate::where('notification_type_id', $type->id)->delete();
            $type->delete();
        }
    }
};

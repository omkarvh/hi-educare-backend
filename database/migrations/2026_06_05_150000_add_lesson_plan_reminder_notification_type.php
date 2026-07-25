<?php

declare(strict_types=1);

use App\Models\NotificationTemplate;
use App\Models\NotificationType;
use Illuminate\Database\Migrations\Migration;

/**
 * Registers the `lesson_plan_reminder` notification type + its platform-default
 * templates (school_id = NULL). Templates seed INACTIVE — the notification class
 * carries hardcoded fallbacks, so behaviour is identical until a superadmin/school
 * activates or overrides one. Because the type is active, it auto-appears in
 * Settings → Notifications for per-channel toggles (no setting row = sends nothing).
 * Categories drive Communication Wallet pricing (whatsapp=utility, sms=transactional).
 * Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        $type = NotificationType::updateOrCreate(
            ['name' => 'lesson_plan_reminder'],
            [
                'description' => 'Weekly reminder to teachers to submit lesson plans for the coming week.',
                'icon'        => 'fas fa-clipboard-list',
                'is_active'   => true,
            ]
        );

        $templates = [
            'email' => [
                'subject'  => 'Lesson plans due for {{week_range}}',
                'body'     => "Hello {{teacher_name}},\n\nThis is a reminder to submit your lesson plan(s) for {{week_range}}.\nYou have {{pending_count}} plan(s) still to submit.\n\nPlease submit by {{deadline_day}}, {{deadline_time}}.\nOpen the planner: {{portal_link}}\n\n- {{school_name}}",
                'category' => null,
            ],
            'sms' => [
                'body'     => "Reminder: submit your lesson plan(s) for {{week_range}} ({{pending_count}} pending) by {{deadline_day}} {{deadline_time}}. - {{school_short_name}}",
                'category' => 'transactional',
            ],
            'whatsapp' => [
                'provider' => 'sendwapi',
                'body'     => "📝 *Lesson Plan Reminder*\n\nHello {{teacher_name}},\nPlease submit your lesson plan(s) for *{{week_range}}*.\n\n📋 *Pending:* {{pending_count}}\n⏰ *Deadline:* {{deadline_day}} {{deadline_time}}\n\nOpen the planner: {{portal_link}}\n- {{school_name}}",
                'category' => 'utility',
            ],
            'push' => [
                'subject'  => '📝 Lesson Plan Reminder',
                'body'     => 'Submit your lesson plan(s) for {{week_range}} ({{pending_count}} pending).',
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
        if ($type = NotificationType::where('name', 'lesson_plan_reminder')->first()) {
            NotificationTemplate::where('notification_type_id', $type->id)->delete();
            $type->delete();
        }
    }
};

<?php

declare(strict_types=1);

use App\Models\NotificationType;
use App\Models\School;
use App\Models\SchoolNotificationSetting;
use Illuminate\Database\Migrations\Migration;

/**
 * Parent-facing notification for a published exam datesheet.
 *
 * Seeded push-only for existing schools, same reasoning as the gate-pass types:
 * push is free, while SMS costs money and needs a DLT-registered template. A
 * school turns the other channels on itself under Settings → Notifications.
 *
 * Without a settings row the notification's via() returns [] and nothing sends
 * at all, so the row has to exist per school rather than waiting for someone to
 * discover the settings screen.
 */
return new class extends Migration
{
    private const TYPE = [
        'name' => 'exam_datesheet',
        'description' => 'Tell parents the datesheet for an exam has been published',
        'icon' => 'fas fa-calendar-alt',
    ];

    public function up(): void
    {
        $row = NotificationType::firstOrCreate(
            ['name' => self::TYPE['name']],
            self::TYPE + ['is_active' => true]
        );

        School::withoutGlobalScopes()->select('id')->chunkById(200, function ($schools) use ($row) {
            foreach ($schools as $school) {
                SchoolNotificationSetting::firstOrCreate(
                    ['school_id' => $school->id, 'notification_type_id' => $row->id],
                    [
                        'send_email' => false,
                        'send_sms' => false,
                        'send_whatsapp' => false,
                        'send_push' => true,
                    ]
                );
            }
        });
    }

    public function down(): void
    {
        $id = NotificationType::where('name', self::TYPE['name'])->value('id');

        if ($id) {
            SchoolNotificationSetting::where('notification_type_id', $id)->delete();
            NotificationType::whereKey($id)->delete();
        }
    }
};

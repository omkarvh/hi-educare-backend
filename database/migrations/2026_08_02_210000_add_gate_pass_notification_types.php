<?php

declare(strict_types=1);

use App\Models\NotificationType;
use App\Models\School;
use App\Models\SchoolNotificationSetting;
use Illuminate\Database\Migrations\Migration;

/**
 * Parent-facing gate pass notifications.
 *
 * Two types rather than one, because a school may reasonably want the exit alert
 * ("your child has left with X") without the advance one — the office usually issues
 * the pass with the parent standing right there, so telling them then is noise.
 *
 * Default settings rows are created for existing schools with **push only**: push is
 * free, while SMS costs money and needs DLT-registered templates. A school turns SMS
 * on itself under Settings → Notifications.
 */
return new class extends Migration
{
    private const TYPES = [
        [
            'name' => 'gate_pass_issued',
            'description' => 'Tell a parent a gate pass has been approved for their child',
            'icon' => 'fas fa-door-open',
        ],
        [
            'name' => 'gate_pass_exit',
            'description' => "Tell a parent their child has left the campus, and who collected them",
            'icon' => 'fas fa-sign-out-alt',
        ],
    ];

    public function up(): void
    {
        foreach (self::TYPES as $type) {
            $row = NotificationType::firstOrCreate(
                ['name' => $type['name']],
                $type + ['is_active' => true]
            );

            // Without a settings row the notification's via() returns [] and nothing
            // sends, so seed one per school rather than making every school discover
            // the settings screen first.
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
    }

    public function down(): void
    {
        $ids = NotificationType::whereIn('name', array_column(self::TYPES, 'name'))->pluck('id');

        SchoolNotificationSetting::whereIn('notification_type_id', $ids)->delete();
        NotificationType::whereIn('id', $ids)->delete();
    }
};

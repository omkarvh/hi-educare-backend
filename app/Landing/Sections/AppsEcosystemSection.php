<?php

namespace App\Landing\Sections;

class AppsEcosystemSection extends SectionType
{
    public static function key(): string { return 'apps_ecosystem'; }
    public static function label(): string { return 'Apps Ecosystem'; }
    public static function group(): string { return 'Content'; }
    public static function icon(): string { return 'fa-shapes'; }
    public static function blurb(): string { return 'Connected apps grid with platform chips — one platform, many apps.'; }

    public static function defaultTitle(): ?string { return 'One Platform. {6 Apps.}'; }
    public static function defaultSubtitle(): ?string { return 'Ecosystem'; }

    public static function defaults(): array
    {
        return [
            'description' => 'Every stakeholder gets a purpose-built app — all connected to the same live data.',
            'apps' => [
                ['name' => 'Admin Panel', 'icon' => 'fas fa-desktop', 'platform' => 'Web', 'desc' => 'Full school management dashboard.', 'link' => ''],
                ['name' => 'Parent App', 'icon' => 'fas fa-user-friends', 'platform' => 'Android / iOS', 'desc' => 'Fees, homework, attendance and chat.', 'link' => ''],
                ['name' => 'Staff App', 'icon' => 'fas fa-chalkboard-teacher', 'platform' => 'Android / iOS', 'desc' => 'Attendance, marks and leave on the go.', 'link' => ''],
                ['name' => 'Driver App', 'icon' => 'fas fa-bus', 'platform' => 'Android', 'desc' => 'Live GPS route and pickup tracking.', 'link' => ''],
                ['name' => 'Biometric Agent', 'icon' => 'fas fa-fingerprint', 'platform' => 'Windows', 'desc' => 'Device sync for ZKTeco attendance.', 'link' => ''],
                ['name' => 'School Website', 'icon' => 'fas fa-globe', 'platform' => 'Web', 'desc' => 'Public website builder per school.', 'link' => ''],
            ],
        ];
    }
}

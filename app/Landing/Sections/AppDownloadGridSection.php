<?php

namespace App\Landing\Sections;

class AppDownloadGridSection extends SectionType
{
    public static function key(): string { return 'app_download_grid'; }
    public static function label(): string { return 'App Download Grid (4 Columns)'; }
    public static function icon(): string { return 'fa-download'; }
    public static function blurb(): string { return 'Four-column grid promoting your mobile and desktop apps.'; }

    public static function defaultTitle(): ?string { return 'Download Our Apps'; }
    public static function defaultSubtitle(): ?string { return 'Get Started Now'; }

    public static function defaults(): array
    {
        return [
            'description' => 'Access all school features on the go with our dedicated mobile and desktop applications.',
            'apps' => [
                ['name' => 'Student Parent APP', 'icon' => 'fas fa-user-graduate', 'desc' => 'Check attendance, fees, and homework.', 'link' => '#'],
                ['name' => 'Staff APP', 'icon' => 'fas fa-user-tie', 'desc' => 'Manage classes, attendance, and leave.', 'link' => '#'],
                ['name' => 'Driver APP', 'icon' => 'fas fa-bus', 'desc' => 'Track routes and student pick-ups.', 'link' => '#'],
                ['name' => 'Biometric Windows Agent', 'icon' => 'fas fa-fingerprint', 'desc' => 'Sync biometric data to the cloud.', 'link' => '#'],
            ],
        ];
    }
}

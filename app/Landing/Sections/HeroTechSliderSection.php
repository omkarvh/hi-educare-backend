<?php

namespace App\Landing\Sections;

class HeroTechSliderSection extends SectionType
{
    public static function key(): string { return 'hero_tech_slider'; }
    public static function label(): string { return 'Hero (Tech Dark Slider)'; }
    public static function group(): string { return 'Hero'; }
    public static function icon(): string { return 'fa-rocket'; }
    public static function blurb(): string { return 'Dark multi-slide hero with badges, stats and dual call-to-actions.'; }

    public static function defaultTitle(): ?string { return 'The {Ultimate} School ERP'; }

    public static function defaults(): array
    {
        return [
            'autoplay_speed' => 5000,
            'slides' => [
                [
                    'badge' => '🚀 Next-Gen School Management',
                    'title' => 'The {Ultimate} School ERP',
                    'description' => 'Multi-school management with 50+ modules, 3 mobile apps, biometric integration, and complete source code ownership.',
                    'cta_primary_text' => 'Start Free Trial',
                    'cta_primary_link' => '/register',
                    'cta_secondary_text' => 'View Live Demo',
                    'cta_secondary_link' => '#demo-videos',
                    'image' => '',
                    'stats' => [
                        ['number' => '50+', 'label' => 'Modules'],
                        ['number' => '500+', 'label' => 'Schools'],
                        ['number' => '3', 'label' => 'Mobile Apps'],
                        ['number' => '99.9%', 'label' => 'Uptime'],
                    ],
                ],
                [
                    'badge' => '📱 Flutter Mobile Apps',
                    'title' => 'Parent, Staff & {Driver} Apps',
                    'description' => 'Real-time notifications, attendance tracking, fee payments, homework, GPS bus tracking — all from the parent\'s phone.',
                    'cta_primary_text' => 'Download APK',
                    'cta_primary_link' => '#',
                    'cta_secondary_text' => 'Watch Demo',
                    'cta_secondary_link' => '#demo-videos',
                    'image' => '',
                    'stats' => [],
                ],
            ],
        ];
    }
}

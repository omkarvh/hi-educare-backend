<?php

namespace App\Landing\Sections;

class HeroSliderSection extends SectionType
{
    public static function key(): string { return 'hero_slider'; }
    public static function label(): string { return 'Hero (Polished Slider)'; }
    public static function group(): string { return 'Hero'; }
    public static function icon(): string { return 'fa-layer-group'; }
    public static function blurb(): string { return 'Clean fading slider — eyebrow, headline and image per slide, minimal brand-styled controls.'; }

    public static function defaultTitle(): ?string { return 'Run Your {Entire School} From One Place'; }

    public static function defaults(): array
    {
        return [
            'autoplay' => 6000,
            'slides' => [
                [
                    'eyebrow' => 'All-in-One School Platform',
                    'title' => 'Run Your {Entire School} From One Place',
                    'description' => 'Admissions, fees, attendance, exams and parent communication — beautifully connected in a single system.',
                    'image' => '',
                    'cta_text' => 'Start Free Trial',
                    'cta_link' => '/register',
                    'cta2_text' => 'See How It Works',
                    'cta2_link' => '/#contact',
                ],
                [
                    'eyebrow' => 'Parent & Staff Apps',
                    'title' => 'Everyone Stays {Connected}',
                    'description' => 'Dedicated mobile apps keep parents informed and staff productive — attendance, homework and fees in their pocket.',
                    'image' => '',
                    'cta_text' => 'Explore the Apps',
                    'cta_link' => '/#apps',
                    'cta2_text' => '',
                    'cta2_link' => '',
                ],
            ],
        ];
    }

    protected static function thumbPattern(): array
    {
        return [
            ['r', 10, 16, 30, 6, 3, 'b'],
            ['r', 10, 28, 52, 8, 3, 'a'],
            ['r', 10, 42, 40, 4, 2, 'c'],
            ['r', 10, 54, 22, 8, 4, 'a'],
            ['r', 36, 54, 22, 8, 4, 'b'],
            ['r', 72, 14, 38, 50, 5, 'b'],
            ['c', 14, 72, 2.5, 'a'], ['c', 23, 72, 2.5, 'c'], ['c', 32, 72, 2.5, 'c'],
        ];
    }
}

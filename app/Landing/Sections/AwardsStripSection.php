<?php

namespace App\Landing\Sections;

class AwardsStripSection extends SectionType
{
    public static function key(): string { return 'awards_strip'; }
    public static function label(): string { return 'Awards Strip'; }
    public static function group(): string { return 'Social proof'; }
    public static function icon(): string { return 'fa-trophy'; }
    public static function blurb(): string { return 'Row of recognitions and awards with year and organisation.'; }

    public static function defaultTitle(): ?string { return 'Recognised & {Awarded}'; }

    public static function defaults(): array
    {
        return [
            'awards' => [
                ['title' => 'Best School ERP', 'org' => 'EdTech Awards', 'year' => '2025', 'icon' => 'fas fa-trophy'],
                ['title' => 'Top SaaS Product', 'org' => 'SaaS Summit', 'year' => '2025', 'icon' => 'fas fa-medal'],
                ['title' => 'Innovation in Education', 'org' => 'EduWorld', 'year' => '2024', 'icon' => 'fas fa-award'],
            ],
        ];
    }
}

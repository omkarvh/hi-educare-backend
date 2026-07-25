<?php

namespace App\Landing\Sections;

class RatingsBarSection extends SectionType
{
    public static function key(): string { return 'ratings_bar'; }
    public static function label(): string { return 'Ratings Bar (Multi-Platform)'; }
    public static function group(): string { return 'Social proof'; }
    public static function icon(): string { return 'fa-star'; }
    public static function blurb(): string { return 'Aggregate score plus per-platform star ratings in one band.'; }

    public static function defaultTitle(): ?string { return 'Rated {4.8/5} by Schools Everywhere'; }

    public static function defaults(): array
    {
        return [
            'overall' => '4.8',
            'items' => [
                ['platform' => 'Google Reviews', 'icon' => 'fab fa-google', 'rating' => '4.8'],
                ['platform' => 'Trustpilot', 'icon' => 'fas fa-star', 'rating' => '4.7'],
                ['platform' => 'Play Store', 'icon' => 'fab fa-google-play', 'rating' => '4.6'],
                ['platform' => 'Capterra', 'icon' => 'fas fa-comment-dots', 'rating' => '4.8'],
            ],
        ];
    }
}

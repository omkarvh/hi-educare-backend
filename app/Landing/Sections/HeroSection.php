<?php

namespace App\Landing\Sections;

class HeroSection extends SectionType
{
    public static function key(): string { return 'hero'; }
    public static function label(): string { return 'Hero (Classic)'; }
    public static function group(): string { return 'Hero'; }
    public static function icon(): string { return 'fa-heading'; }
    public static function blurb(): string { return 'Classic hero with headline, supporting text and call-to-action buttons.'; }
}

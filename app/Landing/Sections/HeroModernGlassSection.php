<?php

namespace App\Landing\Sections;

class HeroModernGlassSection extends SectionType
{
    public static function key(): string { return 'hero_modern_glass'; }
    public static function label(): string { return 'Hero (Modern Glass Effect)'; }
    public static function group(): string { return 'Hero'; }
    public static function icon(): string { return 'fa-laptop-code'; }
    public static function blurb(): string { return 'High-impact intro with glassmorphism effects and modern typography.'; }
}

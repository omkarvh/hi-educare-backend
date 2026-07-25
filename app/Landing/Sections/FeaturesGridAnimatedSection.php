<?php

namespace App\Landing\Sections;

class FeaturesGridAnimatedSection extends SectionType
{
    public static function key(): string { return 'features_grid_animated'; }
    public static function label(): string { return 'Features Grid (Animated)'; }
    public static function group(): string { return 'Content'; }
    public static function icon(): string { return 'fa-th-large'; }
    public static function blurb(): string { return 'Grid of feature cards with smooth hover animations.'; }
}

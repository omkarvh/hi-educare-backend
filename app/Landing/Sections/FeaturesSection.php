<?php

namespace App\Landing\Sections;

class FeaturesSection extends SectionType
{
    public static function key(): string { return 'features'; }
    public static function label(): string { return 'Features List (Simple)'; }
    public static function group(): string { return 'Content'; }
    public static function icon(): string { return 'fa-list'; }
    public static function blurb(): string { return 'Simple list of features with icons and short descriptions.'; }
}

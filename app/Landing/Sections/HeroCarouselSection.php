<?php

namespace App\Landing\Sections;

class HeroCarouselSection extends SectionType
{
    public static function key(): string { return 'hero_carousel'; }
    public static function label(): string { return 'Hero (Image Carousel)'; }
    public static function group(): string { return 'Hero'; }
    public static function icon(): string { return 'fa-images'; }
    public static function blurb(): string { return 'Full-width image slider with text overlays and call-to-action buttons.'; }

    protected static function thumbPattern(): array
    {
        return [['r',10,12,100,48,4,'b'], ['r',20,26,48,7,3,'a'], ['r',20,38,36,5,2,'c'], ['c',52,68,3,'a'], ['c',62,68,3,'c'], ['c',72,68,3,'c']];
    }
}

<?php

namespace App\Landing\Sections;

class GallerySection extends SectionType
{
    public static function key(): string { return 'gallery'; }
    public static function label(): string { return 'Gallery / Portfolio (Masonry)'; }
    public static function group(): string { return 'Content'; }
    public static function icon(): string { return 'fa-images'; }
    public static function blurb(): string { return 'Masonry grid gallery to showcase activities.'; }

    protected static function thumbPattern(): array
    {
        return [['r',12,12,30,34,3,'b'], ['r',46,12,30,20,3,'c'], ['r',80,12,28,26,3,'b'], ['r',12,50,30,18,3,'c'], ['r',46,36,30,32,3,'b'], ['r',80,42,28,26,3,'c']];
    }
}

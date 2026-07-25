<?php

namespace App\Landing\Sections;

class BlogFeedSection extends SectionType
{
    public static function key(): string { return 'blog_feed'; }
    public static function label(): string { return 'Latest Blog Posts'; }
    public static function group(): string { return 'Content'; }
    public static function icon(): string { return 'fa-newspaper'; }
    public static function blurb(): string { return 'Automatically shows your three newest published blog posts.'; }

    public static function defaultTitle(): ?string { return 'From Our {Blog}'; }

    public static function defaults(): array
    {
        return ['count' => 3];
    }
}

<?php

namespace App\Landing\Sections;

class TestimonialsGridSection extends SectionType
{
    public static function key(): string { return 'testimonials_grid'; }
    public static function label(): string { return 'Testimonials (Grid)'; }
    public static function group(): string { return 'Social proof'; }
    public static function icon(): string { return 'fa-comment-alt'; }
    public static function blurb(): string { return 'Showcase customer reviews in a clean grid layout.'; }
}

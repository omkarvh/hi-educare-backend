<?php

namespace App\Landing\Sections;

class CtaSection extends SectionType
{
    public static function key(): string { return 'cta'; }
    public static function label(): string { return 'Call to Action Block'; }
    public static function group(): string { return 'Conversion'; }
    public static function icon(): string { return 'fa-bullhorn'; }
    public static function blurb(): string { return 'Bold call-to-action band to drive sign-ups.'; }
}

<?php

namespace App\Landing\Sections;

class ContactSection extends SectionType
{
    public static function key(): string { return 'contact'; }
    public static function label(): string { return 'Contact Form (with Map & SMTP)'; }
    public static function group(): string { return 'Conversion'; }
    public static function icon(): string { return 'fa-envelope'; }
    public static function blurb(): string { return 'Contact form with address and map placeholder.'; }
}

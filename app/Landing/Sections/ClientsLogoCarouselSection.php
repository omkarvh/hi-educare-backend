<?php

namespace App\Landing\Sections;

class ClientsLogoCarouselSection extends SectionType
{
    public static function key(): string { return 'clients_logo_carousel'; }
    public static function label(): string { return 'Clients (Logo Carousel)'; }
    public static function group(): string { return 'Social proof'; }
    public static function icon(): string { return 'fa-handshake'; }
    public static function blurb(): string { return 'Infinite scrolling carousel of client and partner logos.'; }
}

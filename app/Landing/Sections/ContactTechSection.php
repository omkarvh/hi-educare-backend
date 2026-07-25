<?php

namespace App\Landing\Sections;

class ContactTechSection extends SectionType
{
    public static function key(): string { return 'contact_tech'; }
    public static function label(): string { return 'Contact Form (Tech Dark)'; }
    public static function group(): string { return 'Conversion'; }
    public static function icon(): string { return 'fa-paper-plane'; }
    public static function blurb(): string { return 'Dark-style contact block with socials, WhatsApp and a mail form.'; }

    public static function defaultTitle(): ?string { return 'Get In {Touch}'; }
    public static function defaultSubtitle(): ?string { return 'Have questions? We\'d love to hear from you.'; }

    public static function defaults(): array
    {
        return [
            'email' => 'hello@projectworlds.in',
            'phone' => '+91 6263056779',
            'whatsapp' => '916263056779',
            'address' => 'Indore, Madhya Pradesh, India',
            'socials' => [
                ['icon' => 'fab fa-github', 'url' => '', 'label' => 'GitHub'],
                ['icon' => 'fab fa-youtube', 'url' => '', 'label' => 'YouTube'],
                ['icon' => 'fab fa-linkedin-in', 'url' => '', 'label' => 'LinkedIn'],
            ],
        ];
    }
}

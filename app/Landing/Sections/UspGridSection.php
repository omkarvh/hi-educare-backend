<?php

namespace App\Landing\Sections;

class UspGridSection extends SectionType
{
    public static function key(): string { return 'usp_grid'; }
    public static function label(): string { return 'USP Grid (Icons)'; }
    public static function icon(): string { return 'fa-check-circle'; }
    public static function blurb(): string { return 'Highlight "Why Choose Us" points or key benefits.'; }

    public static function defaultTitle(): ?string { return 'All-in-One {School} Solution'; }
    public static function defaultSubtitle(): ?string { return 'Why Choose Us'; }

    public static function defaults(): array
    {
        return [
            'description' => 'The most comprehensive school management solution built with modern technology.',
            'modules' => [
                ['title' => 'Multi-School', 'icon' => 'fas fa-university'],
                ['title' => 'Mobile Apps', 'icon' => 'fas fa-mobile-alt'],
                ['title' => 'Biometric', 'icon' => 'fas fa-fingerprint'],
                ['title' => 'WhatsApp', 'icon' => 'fab fa-whatsapp'],
                ['title' => 'Online Exams', 'icon' => 'fas fa-laptop-code'],
                ['title' => 'Fee Portal', 'icon' => 'fas fa-credit-card'],
            ],
        ];
    }
}

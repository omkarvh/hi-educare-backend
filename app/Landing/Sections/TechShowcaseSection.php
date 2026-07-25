<?php

namespace App\Landing\Sections;

class TechShowcaseSection extends SectionType
{
    public static function key(): string { return 'tech_showcase'; }
    public static function label(): string { return 'Tech Showcase (Script Seller)'; }
    public static function icon(): string { return 'fa-microchip'; }
    public static function blurb(): string { return 'Source-code sales pitch: tech stack, what\'s included, demo links, requirements.'; }

    public static function defaultTitle(): ?string { return 'Built for {Developers} & Entrepreneurs'; }
    public static function defaultSubtitle(): ?string { return 'Complete source code with full ownership. Deploy your own SaaS or resell to schools with zero royalties.'; }

    public static function defaults(): array
    {
        return [
            'version' => '2.0',
            'last_updated' => date('M Y'),
            'highlights' => [
                ['number' => '50+', 'label' => 'Modules'],
                ['number' => '3', 'label' => 'Mobile Apps'],
                ['number' => '100%', 'label' => 'Source Code'],
                ['number' => '0%', 'label' => 'Royalty Fee'],
            ],
            'tech_stack' => [
                ['name' => 'Laravel 12', 'icon' => 'fab fa-laravel', 'color' => '#FF2D20', 'desc' => 'Backend Framework'],
                ['name' => 'Flutter', 'icon' => 'fab fa-google', 'color' => '#02569B', 'desc' => 'Mobile Apps (Android & iOS)'],
                ['name' => 'MySQL', 'icon' => 'fas fa-database', 'color' => '#4479A1', 'desc' => 'Database Engine'],
                ['name' => 'Bootstrap 5', 'icon' => 'fab fa-bootstrap', 'color' => '#7952B3', 'desc' => 'Frontend UI Framework'],
                ['name' => 'REST API', 'icon' => 'fas fa-plug', 'color' => '#10B981', 'desc' => 'Mobile & 3rd Party Integration'],
                ['name' => 'AdminLTE 3', 'icon' => 'fas fa-layer-group', 'color' => '#F59E0B', 'desc' => 'Admin Dashboard'],
            ],
            'whats_included' => [
                ['icon' => 'fas fa-code', 'title' => 'Full Source Code', 'desc' => '100% unencrypted, well-documented Laravel + Flutter source code.'],
                ['icon' => 'fas fa-mobile-alt', 'title' => '3 Mobile Apps', 'desc' => 'Parent App, Staff App, & Driver App — Flutter-based, ready for stores.'],
                ['icon' => 'fas fa-desktop', 'title' => 'Admin Web Panel', 'desc' => 'Multi-school super admin + school-level admin with 50+ modules.'],
                ['icon' => 'fas fa-fingerprint', 'title' => 'Biometric Agent', 'desc' => 'Windows desktop agent for ZKTeco biometric attendance sync.'],
                ['icon' => 'fas fa-book', 'title' => 'Documentation', 'desc' => 'Step-by-step installation guide, update guide, and API docs.'],
                ['icon' => 'fas fa-headset', 'title' => '6-Month Support', 'desc' => 'Priority WhatsApp + email support for installation and bugs.'],
            ],
            'demo_links' => [
                ['label' => 'Live Admin Demo', 'url' => '', 'icon' => 'fas fa-external-link-alt', 'type' => 'primary'],
                ['label' => 'Parent App (APK)', 'url' => '', 'icon' => 'fab fa-google-play', 'type' => 'success'],
                ['label' => 'Staff App (APK)', 'url' => '', 'icon' => 'fab fa-google-play', 'type' => 'info'],
                ['label' => 'View Docs', 'url' => '', 'icon' => 'fas fa-file-alt', 'type' => 'secondary'],
            ],
            'server_requirements' => [
                'PHP 8.2+', 'MySQL 8.0+ / MariaDB 10.6+', 'Composer 2.x', 'Node.js 18+',
                'Apache / Nginx', 'SSL Certificate', '2GB+ RAM', 'cPanel / aaPanel / VPS',
            ],
        ];
    }
}

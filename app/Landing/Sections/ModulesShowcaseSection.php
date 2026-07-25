<?php

namespace App\Landing\Sections;

class ModulesShowcaseSection extends SectionType
{
    public static function key(): string { return 'modules_showcase'; }
    public static function label(): string { return 'Modules Showcase (50+ Grid)'; }
    public static function icon(): string { return 'fa-th'; }
    public static function blurb(): string { return 'Filterable grid of every module, grouped by category.'; }

    public static function defaultTitle(): ?string { return 'Explore {50+} Powerful Modules'; }
    public static function defaultSubtitle(): ?string { return 'Every module you need to run a modern school — from admissions to alumni.'; }

    public static function defaults(): array
    {
        return [
            'categories' => ['Core', 'Academic', 'Finance', 'Communication', 'Apps & Integration'],
            'modules' => [
                ['name' => 'Student Management', 'icon' => 'fas fa-user-graduate', 'category' => 'Core', 'desc' => 'Complete student records, profiles, ID cards.'],
                ['name' => 'Multi-School Panel', 'icon' => 'fas fa-university', 'category' => 'Core', 'desc' => 'Manage multiple schools from one dashboard.'],
                ['name' => 'Online Exams', 'icon' => 'fas fa-laptop-code', 'category' => 'Academic', 'desc' => 'MCQ and subjective exams with auto-grading.'],
                ['name' => 'Attendance', 'icon' => 'fas fa-fingerprint', 'category' => 'Academic', 'desc' => 'Manual, biometric, and app-based tracking.'],
                ['name' => 'Fee Collection', 'icon' => 'fas fa-credit-card', 'category' => 'Finance', 'desc' => 'Online payments, auto receipts, due reminders.'],
                ['name' => 'WhatsApp Alerts', 'icon' => 'fab fa-whatsapp', 'category' => 'Communication', 'desc' => 'Fee reminders and attendance alerts via WhatsApp.'],
                ['name' => 'Parent App', 'icon' => 'fas fa-mobile-alt', 'category' => 'Apps & Integration', 'desc' => 'Flutter app for parents.'],
                ['name' => 'REST API', 'icon' => 'fas fa-plug', 'category' => 'Apps & Integration', 'desc' => 'Full API for custom integrations.'],
            ],
        ];
    }

    protected static function thumbPattern(): array
    {
        return [['r',12,10,20,7,3,'a'], ['r',36,10,20,7,3,'b'], ['r',60,10,20,7,3,'b'], ['r',12,24,22,20,3,'b'], ['r',38,24,22,20,3,'b'], ['r',64,24,22,20,3,'b'], ['r',90,24,18,20,3,'b'], ['r',12,48,22,20,3,'b'], ['r',38,48,22,20,3,'b'], ['r',64,48,22,20,3,'b'], ['r',90,48,18,20,3,'b']];
    }
}

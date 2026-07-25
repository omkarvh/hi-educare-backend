<?php

namespace Database\Seeders;

use App\Models\LandingPageTemplate;
use Illuminate\Database\Seeder;

class LandingPageTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'name' => 'Classic School',
                'slug' => 'classic_school',
                'description' => 'Traditional school website with a clean, professional layout. Hero banner, about section, latest notices, upcoming events, photo gallery, and contact information.',
                'color_presets' => [
                    ['name' => 'Royal Blue', 'primary' => '#1a56db', 'secondary' => '#1e3a5f', 'accent' => '#f59e0b', 'bg_mode' => 'light'],
                    ['name' => 'Forest Green', 'primary' => '#166534', 'secondary' => '#14532d', 'accent' => '#eab308', 'bg_mode' => 'light'],
                    ['name' => 'Maroon Heritage', 'primary' => '#7f1d1d', 'secondary' => '#450a0a', 'accent' => '#d97706', 'bg_mode' => 'light'],
                    ['name' => 'Navy Gold', 'primary' => '#1e3a5f', 'secondary' => '#0c2340', 'accent' => '#c59d5f', 'bg_mode' => 'light'],
                ],
                'default_sections' => ['hero', 'about', 'notices', 'events', 'gallery', 'contact'],
                'is_active' => true,
            ],
            [
                'name' => 'Modern Academy',
                'slug' => 'modern_academy',
                'description' => 'Contemporary design with gradient accents, animated counters, glassmorphism cards, and a masonry photo gallery. Perfect for progressive schools.',
                'color_presets' => [
                    ['name' => 'Ocean Gradient', 'primary' => '#0ea5e9', 'secondary' => '#6366f1', 'accent' => '#f43f5e', 'bg_mode' => 'light'],
                    ['name' => 'Sunset Vibes', 'primary' => '#f97316', 'secondary' => '#ec4899', 'accent' => '#8b5cf6', 'bg_mode' => 'light'],
                    ['name' => 'Emerald Tech', 'primary' => '#10b981', 'secondary' => '#06b6d4', 'accent' => '#f59e0b', 'bg_mode' => 'light'],
                    ['name' => 'Dark Mode Pro', 'primary' => '#818cf8', 'secondary' => '#a78bfa', 'accent' => '#34d399', 'bg_mode' => 'dark'],
                ],
                'default_sections' => ['hero', 'about', 'stats', 'notices', 'events', 'gallery', 'contact'],
                'is_active' => true,
            ],
            [
                'name' => 'Minimal Clean',
                'slug' => 'minimal_clean',
                'description' => 'Minimalist, typography-focused design with generous whitespace. Elegant and distraction-free, ideal for premium institutions.',
                'color_presets' => [
                    ['name' => 'Ink & Paper', 'primary' => '#18181b', 'secondary' => '#3f3f46', 'accent' => '#2563eb', 'bg_mode' => 'light'],
                    ['name' => 'Warm Earth', 'primary' => '#78350f', 'secondary' => '#92400e', 'accent' => '#059669', 'bg_mode' => 'light'],
                    ['name' => 'Slate Modern', 'primary' => '#334155', 'secondary' => '#475569', 'accent' => '#0891b2', 'bg_mode' => 'light'],
                ],
                'default_sections' => ['hero', 'about', 'notices', 'events', 'gallery', 'contact'],
                'is_active' => true,
            ],
            [
                'name' => 'Indian Gov Style',
                'slug' => 'indian_gov',
                'description' => 'Official government-style layout typical for Indian schools. Features tricolor accents, structured tabular data, formal typography, and a scrolling marquee for circulars.',
                'color_presets' => [
                    ['name' => 'Tricolor Heritage', 'primary' => '#FF9933', 'secondary' => '#138808', 'accent' => '#000080', 'bg_mode' => 'light'],
                    ['name' => 'Navy Formal', 'primary' => '#000080', 'secondary' => '#1a1a1a', 'accent' => '#FF9933', 'bg_mode' => 'light'],
                    ['name' => 'Green Board', 'primary' => '#138808', 'secondary' => '#2c3e50', 'accent' => '#FF9933', 'bg_mode' => 'light'],
                ],
                'default_sections' => ['hero', 'notices', 'about', 'stats', 'events', 'gallery', 'contact'],
                'is_active' => true,
            ],
            [
                'name' => 'Flashy University',
                'slug' => 'university_flashy',
                'description' => 'A highly dynamic, moving-elements heavy design with carousels, marquees, animated counters, and bold colors. Perfect for modern universities.',
                'color_presets' => [
                    ['name' => 'Cyber Purple', 'primary' => '#6b21a8', 'secondary' => '#1e1b4b', 'accent' => '#f43f5e', 'bg_mode' => 'light'],
                    ['name' => 'Crimson Gold', 'primary' => '#991b1b', 'secondary' => '#27272a', 'accent' => '#eab308', 'bg_mode' => 'light'],
                    ['name' => 'Neon Blue', 'primary' => '#1d4ed8', 'secondary' => '#0f172a', 'accent' => '#06b6d4', 'bg_mode' => 'dark'],
                ],
                'default_sections' => ['hero', 'stats', 'about', 'notices', 'gallery', 'events', 'contact'],
                'is_active' => true,
            ],
        ];

        foreach ($templates as $template) {
            LandingPageTemplate::updateOrCreate(
                ['slug' => $template['slug']],
                $template
            );
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\SchoolLandingConfig;
use App\Models\SchoolWebsite\Config;
use App\Models\SchoolWebsite\Page;
use App\Models\SchoolWebsite\Section;
use App\Models\SchoolWebsite\SectionTemplate;
use App\Models\SchoolWebsite\Slide;
use Illuminate\Console\Command;

/**
 * Convert a legacy `school_landing_configs` row into the new section-builder
 * system (config + a Home page with sections). Idempotent and per-school.
 *
 *   php artisan website:migrate-data           # all schools
 *   php artisan website:migrate-data --school=5 # one school
 */
class MigrateSchoolWebsiteData extends Command
{
    protected $signature = 'website:migrate-data {--school= : Only migrate this school_id}';

    protected $description = 'Migrate legacy landing configs into the new section-builder website';

    /** Old sections_order value => new section_type. */
    private const SECTION_MAP = [
        'hero' => 'hero_slider', 'about' => 'about', 'stats' => 'stats',
        'notices' => 'notices', 'events' => 'events', 'gallery' => 'gallery',
        'contact' => 'contact',
    ];

    public function handle(): int
    {
        $query = SchoolLandingConfig::withoutGlobalScopes();
        if ($school = $this->option('school')) {
            $query->where('school_id', $school);
        }

        $legacyConfigs = $query->get();
        if ($legacyConfigs->isEmpty()) {
            $this->warn('No legacy landing configs found.');
            return self::SUCCESS;
        }

        $templates = SectionTemplate::all()->groupBy('section_type');

        foreach ($legacyConfigs as $legacy) {
            $this->migrateOne($legacy, $templates);
        }

        $this->info("Migrated {$legacyConfigs->count()} school(s).");
        return self::SUCCESS;
    }

    private function migrateOne(SchoolLandingConfig $legacy, $templates): void
    {
        $schoolId = $legacy->school_id;

        // 1. Config. is_enabled / website_mode are set ONLY on first creation so a
        //    re-run never flips a school's live builder site off or changes its mode.
        $config = Config::withoutGlobalScopes()->firstOrNew(['school_id' => $schoolId]);
        if (!$config->exists) {
            $config->is_enabled = (bool) $legacy->is_enabled;
            $config->website_mode = $legacy->website_mode === 'template' ? 'template' : 'builder';
        }
        $config->fill([
            'color_scheme' => $legacy->color_scheme ?: null,
            'social_links' => $legacy->social_links ?: null,
            'seo_config'   => array_filter([
                'title' => $legacy->meta_title, 'description' => $legacy->meta_description,
                'keywords' => $legacy->meta_keywords,
            ]),
            'custom_css'     => $legacy->custom_css,
            'header_scripts' => $legacy->header_scripts,
            'footer_scripts' => $legacy->footer_scripts,
        ]);
        $config->save();

        // 2. Home page
        $page = Page::withoutGlobalScopes()->firstOrCreate(
            ['school_id' => $schoolId, 'slug' => 'home'],
            ['title' => 'Home', 'type' => 'home', 'is_published' => true, 'sort_order' => 0, 'nav_label' => 'Home']
        );

        // 3. Sections from old sections_order (idempotent per type)
        $order = $legacy->sections_order ?: ['hero', 'about', 'notices', 'events', 'gallery', 'contact'];
        $sort = 0;
        foreach ($order as $old) {
            $type = self::SECTION_MAP[$old] ?? null;
            if (!$type) {
                continue;
            }
            $tpl = optional($templates->get($type))->sortBy('sort_order')->first();

            $content = [];
            if ($type === 'about' && $legacy->about_content) {
                $content = ['title' => 'About Us', 'body' => $legacy->about_content];
            }

            Section::withoutGlobalScopes()->updateOrCreate(
                ['school_website_page_id' => $page->id, 'section_type' => $type],
                [
                    'school_id' => $schoolId,
                    'section_template_id' => $tpl?->id,
                    'sort_order' => $sort++,
                    'is_visible' => true,
                    'content' => $content,
                ]
            );
        }

        // 4. Hero image/title -> a Slide
        if ($legacy->hero_title || $legacy->hero_image) {
            Slide::withoutGlobalScopes()->updateOrCreate(
                ['school_id' => $schoolId, 'title' => $legacy->hero_title ?: 'Welcome'],
                [
                    'subtitle' => $legacy->hero_subtitle,
                    'image'    => $legacy->hero_image,
                    'cta_text' => 'Admission Open',
                    'cta_link' => '/admission',
                    'sort_order' => 0,
                    'is_active' => true,
                ]
            );
        }

        $this->line("  ✓ school #{$schoolId}");
    }
}

<?php

namespace Database\Seeders;

use App\Models\SchoolWebsite\SectionTemplate;
use Illuminate\Database\Seeder;

/**
 * Seeds the global catalog of section visual variants for the per-school
 * website builder. Idempotent (updateOrCreate on slug) — safe to re-run.
 *
 *   php artisan db:seed --class=SchoolWebsiteSectionTemplateSeeder
 */
class SchoolWebsiteSectionTemplateSeeder extends Seeder
{
    /**
     * section_type => [ [variant label, style-N], ... ]
     *
     * @var array<string, array<int, array{0: string, 1: string}>>
     */
    private array $catalog = [
        'hero_slider'   => [['Fullscreen Carousel', 'style-1'], ['Split Image + Text', 'style-2'], ['Video Background', 'style-3']],
        'news_ticker'   => [['Marquee Ticker', 'style-1'], ['Slide Ticker', 'style-2']],
        'highlights'    => [['Floating Cards', 'style-1'], ['Icon Strips', 'style-2']],
        'about'         => [['Image + Text + Badge', 'style-1'], ['Full-width Timeline', 'style-2'], ['Video Showcase', 'style-3']],
        'stats'         => [['Counter Cards', 'style-1'], ['Parallax Strip', 'style-2'], ['Gradient Number Cards', 'style-3']],
        'features'      => [['Image Cards Grid', 'style-1'], ['Icon Feature List', 'style-2']],
        'notices'       => [['Card Grid', 'style-1'], ['Timeline List', 'style-2']],
        'events'        => [['Calendar Cards', 'style-1'], ['Horizontal Timeline', 'style-2']],
        'gallery'       => [['Masonry Grid', 'style-1'], ['Carousel + Lightbox', 'style-2']],
        'cta'           => [['Parallax Banner', 'style-1'], ['Gradient Card', 'style-2']],
        'testimonials'  => [['Slider Cards', 'style-1'], ['Quote Grid', 'style-2']],
        'announcements' => [['Scrolling List', 'style-1'], ['Tabbed Panel', 'style-2']],
        'team'          => [['Profile Cards', 'style-1'], ['Minimal List', 'style-2']],
        'faq'           => [['Accordion', 'style-1'], ['Two-column', 'style-2']],
        'contact'       => [['Form + Map + Info', 'style-1'], ['Glassmorphism Card', 'style-2']],
        'results'       => [['Live Lookup + Announced Exams', 'style-1'], ['Results Portal Banner', 'style-2']],
        'toppers'       => [['Pass % + Toppers Podium', 'style-1']],
        'fee_pay'       => [['Pay Fees Online Banner', 'style-1']],
        'custom_html'   => [['Raw HTML Block', 'style-1']],
    ];

    public function run(): void
    {
        foreach ($this->catalog as $type => $variants) {
            $order = 0;
            foreach ($variants as [$label, $style]) {
                $slug = "{$type}-{$style}";

                SectionTemplate::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'section_type'       => $type,
                        'name'               => $label,
                        'preview_image'      => null,
                        'blade_partial_path' => "school-website.v2.sections.{$type}.{$style}",
                        'is_active'          => true,
                        'sort_order'         => $order++,
                    ]
                );
            }
        }
    }
}

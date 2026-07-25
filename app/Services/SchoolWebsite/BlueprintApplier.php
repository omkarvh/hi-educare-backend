<?php

declare(strict_types=1);

namespace App\Services\SchoolWebsite;

use App\Models\AcademicSession;
use App\Models\School;
use App\Models\SchoolWebsite\Config;
use App\Models\SchoolWebsite\Disclosure;
use App\Models\SchoolWebsite\Facility;
use App\Models\SchoolWebsite\NavItem;
use App\Models\SchoolWebsite\Page;
use App\Models\SchoolWebsite\Section;
use App\Models\SchoolWebsite\SectionTemplate;
use App\Models\SchoolWebsite\Slide;
use App\Models\SchoolWebsite\Testimonial;
use App\Services\SchoolWebsite\Blueprints\SiteBlueprint;
use Illuminate\Support\Facades\DB;

/**
 * Applies a SiteBlueprint to a school: seeds theme + pages + sections + slides +
 * facilities + testimonials, producing a finished website. Replaces any existing
 * builder content for that school (the caller confirms this with the user first).
 */
class BlueprintApplier
{
    public function apply(SiteBlueprint $blueprint, School $school, bool $keepEnabledState = true): void
    {
        DB::transaction(function () use ($blueprint, $school, $keepEnabledState) {
            $schoolId = $school->id;

            // Personalise blueprint copy: {school_name}, {city}, {session}, …
            // baked in at apply time so the school can still edit every word.
            $tokens = $this->tokens($school);
            $pages = $this->personalize($blueprint->pages(), $tokens);
            $slides = $this->personalize($blueprint->slides(), $tokens);
            $facilities = $this->personalize($blueprint->facilities(), $tokens);
            $testimonials = $this->personalize($blueprint->testimonials(), $tokens);

            // Section-template slug => id lookup (e.g. "hero_slider-style-1").
            $templateBySlug = SectionTemplate::all()->keyBy('slug');

            // 1. Theme / config
            $config = Config::withoutGlobalScopes()->firstOrNew(['school_id' => $schoolId]);
            $wasEnabled = (bool) $config->is_enabled;
            $theme = $blueprint->theme();
            $config->school_id = $schoolId;
            $config->color_scheme = $theme['colors'] ?? null;
            $config->typography = $theme['typography'] ?? null;
            // Header style suggested by the template; wizard facts (city,
            // affiliation, cta) already in header_config are preserved.
            $headerConfig = $config->header_config ?? [];
            $headerConfig['style'] = $blueprint->headerStyle();
            $config->header_config = $headerConfig;
            $footerConfig = $config->footer_config ?? [];
            $footerConfig['style'] = $blueprint->footerStyle();
            $config->footer_config = $footerConfig;
            $config->website_mode = 'builder';
            $config->is_enabled = $keepEnabledState ? ($wasEnabled ?: true) : true;
            $config->save();

            // 2. Wipe existing builder content for a clean apply.
            Section::withoutGlobalScopes()->where('school_id', $schoolId)->delete();
            Page::withoutGlobalScopes()->where('school_id', $schoolId)->delete();
            Slide::withoutGlobalScopes()->where('school_id', $schoolId)->delete();
            Facility::withoutGlobalScopes()->where('school_id', $schoolId)->delete();
            Testimonial::withoutGlobalScopes()->where('school_id', $schoolId)->delete();
            NavItem::withoutGlobalScopes()->where('school_id', $schoolId)->delete();

            // 3. Pages + sections (+ derive nav from show_in_nav pages)
            $pageSort = 0;
            $navSort = 0;
            foreach ($pages as $pageDef) {
                $page = new Page();
                $page->school_id = $schoolId;
                $page->title = $pageDef['title'];
                $page->slug = $pageDef['slug'];
                $page->type = $pageDef['type'] ?? 'custom';
                $page->nav_label = $pageDef['nav_label'] ?? $pageDef['title'];
                $page->show_in_nav = $pageDef['show_in_nav'] ?? true;
                $page->is_published = true;
                $page->sort_order = $pageSort++;
                $page->save();

                if ($page->show_in_nav) {
                    NavItem::create([
                        'school_id'  => $schoolId,
                        'label'      => $page->nav_label,
                        'type'       => 'page',
                        'target'     => $page->type === 'home' ? '/' : '/' . $page->slug,
                        'sort_order' => $navSort++,
                        'is_visible' => true,
                    ]);
                }

                $sectionSort = 0;
                foreach (($pageDef['sections'] ?? []) as $sec) {
                    $slug = ($sec['type'] ?? '') . '-' . ($sec['style'] ?? 'style-1');
                    $template = $templateBySlug->get($slug);

                    $section = new Section();
                    $section->school_id = $schoolId;
                    $section->school_website_page_id = $page->id;
                    $section->section_type = $sec['type'];
                    $section->section_template_id = $template?->id;
                    $section->content = $sec['content'] ?? [];
                    $section->is_visible = $sec['visible'] ?? true;
                    $section->sort_order = $sectionSort++;
                    $section->save();
                }
            }

            // 3b. Standard CBSE nav link (dedicated route, not a builder page).
            NavItem::create([
                'school_id'  => $schoolId,
                'label'      => 'Mandatory Disclosure',
                'type'       => 'url',
                'target'     => '/mandatory-disclosure',
                'sort_order' => $navSort++,
                'is_visible' => true,
            ]);

            // 4. Slides
            $s = 0;
            foreach ($slides as $slide) {
                Slide::create([
                    'school_id' => $schoolId,
                    'title'     => $slide['title'] ?? null,
                    'subtitle'  => $slide['subtitle'] ?? null,
                    'cta_text'  => $slide['cta_text'] ?? null,
                    'cta_link'  => $slide['cta_link'] ?? null,
                    'image'     => $slide['image'] ?? null,
                    'sort_order' => $s++,
                    'is_active' => true,
                ]);
            }

            // 5. Facilities
            $f = 0;
            foreach ($facilities as $facility) {
                Facility::create([
                    'school_id'   => $schoolId,
                    'title'       => $facility['title'],
                    'description' => $facility['description'] ?? null,
                    'icon'        => $facility['icon'] ?? null,
                    'sort_order'  => $f++,
                    'is_published' => true,
                ]);
            }

            // 6. Testimonials
            $t = 0;
            foreach ($testimonials as $testimonial) {
                Testimonial::create([
                    'school_id'   => $schoolId,
                    'name'        => $testimonial['name'],
                    'role'        => $testimonial['role'] ?? null,
                    'content'     => $testimonial['content'],
                    'sort_order'  => $t++,
                    'is_published' => true,
                ]);
            }
        });
    }

    /**
     * Replacement map for blueprint copy tokens. Every value degrades
     * gracefully when the school hasn't filled the source field yet.
     *
     * @return array<string, string>
     */
    private function tokens(School $school): array
    {
        $session = AcademicSession::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('is_current', true)
            ->value('name');

        $established = Disclosure::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('field_key', 'year_established')
            ->value('value');

        // Quick-facts city override (saved by the template apply wizard).
        $cityOverride = data_get(
            Config::withoutGlobalScopes()->where('school_id', $school->id)->first()?->header_config,
            'city'
        );

        return [
            '{school_name}' => $school->name ?: 'Our School',
            '{affiliation}' => $school->affiliated_by ?: 'CBSE',
            '{principal}'   => $school->principal_name ?: 'the Principal',
            '{session}'     => $session ?: (date('Y').'–'.substr((string) (date('Y') + 1), -2)),
            '{established}' => trim((string) $established) !== '' ? trim((string) $established) : 'our founding',
            '{city}'        => ($cityOverride ?: self::cityFromAddress($school->address)) ?? 'our community',
        ];
    }

    /** Best-effort city/locality from a comma-separated address; null when unsure. */
    public static function cityFromAddress(?string $address): ?string
    {
        $parts = array_map('trim', explode(',', (string) $address));
        for ($i = count($parts) - 1; $i >= 0; $i--) {
            // Drop a trailing PIN code, then accept the last purely-textual segment.
            $part = trim((string) preg_replace('/[-–]?\s*\d{5,6}\s*$/u', '', $parts[$i]));
            if ($part !== '' && !preg_match('/\d/', $part) && mb_strlen($part) <= 30) {
                // Addresses often store the locality in ALL CAPS — normalise.
                return $part === mb_strtoupper($part) ? mb_convert_case($part, MB_CASE_TITLE, 'UTF-8') : $part;
            }
        }

        return null;
    }

    /** Recursively apply token replacements to every string in the structure. */
    private function personalize(mixed $value, array $tokens): mixed
    {
        if (is_string($value)) {
            return strtr($value, $tokens);
        }
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $value[$k] = $this->personalize($v, $tokens);
            }

            return $value;
        }

        return $value;
    }
}

<?php

declare(strict_types=1);

namespace App\Services\SchoolWebsite\Blueprints;

/**
 * A complete, ready-made website as DATA. Applying a blueprint seeds a school's
 * config (theme), pages, sections (with curated content), slides, facilities and
 * testimonials in one shot — producing a finished, professional site instantly.
 *
 * Adding a new premium template = one new subclass. No engine code changes.
 */
abstract class SiteBlueprint
{
    /** Stable unique key (kebab-case). */
    abstract public function key(): string;

    /** Human name shown in the template gallery. */
    abstract public function name(): string;

    /** One-line description. */
    abstract public function description(): string;

    /** Short vibe/tagline for the gallery card. */
    public function tagline(): string
    {
        return '';
    }

    /**
     * Theme tokens.
     *
     * @return array{colors: array<string,string>, typography: array<string,string>}
     */
    abstract public function theme(): array;

    /** Header layout: classic | centered | institutional | compact. */
    public function headerStyle(): string
    {
        return 'classic';
    }

    /** Footer layout: columns | centered | detailed | minimal. */
    public function footerStyle(): string
    {
        return 'columns';
    }

    /**
     * Pages, each: ['title','slug','type','nav_label','show_in_nav','sections'=>[...]]
     * where each section is ['type','style','content'=>[], 'visible'=>true].
     *
     * @return array<int, array<string, mixed>>
     */
    abstract public function pages(): array;

    /**
     * Hero slides. Each: ['title','subtitle','cta_text','cta_link','image'=>null]
     *
     * @return array<int, array<string, mixed>>
     */
    public function slides(): array
    {
        return [];
    }

    /**
     * Facility entries. Each: ['title','description','icon']
     *
     * @return array<int, array<string, mixed>>
     */
    public function facilities(): array
    {
        return [];
    }

    /**
     * Testimonials. Each: ['name','role','content']
     *
     * @return array<int, array<string, mixed>>
     */
    public function testimonials(): array
    {
        return [];
    }
}

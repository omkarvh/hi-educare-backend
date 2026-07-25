<?php

namespace App\Models;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolLandingConfig extends Model
{
    use HasFactory, BelongsToSchool;

    /** @var array<int, string> */
    protected $fillable = [
        'school_id',
        'landing_page_template_id',
        'is_enabled',
        'website_mode',
        'color_scheme',
        'hero_title',
        'hero_subtitle',
        'hero_image',
        'about_content',
        'sections_order',
        'custom_css',
        'header_scripts',
        'footer_scripts',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'og_image',
        'social_links',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'is_enabled'     => 'boolean',
        'color_scheme'   => 'array',
        'sections_order' => 'array',
        'social_links'   => 'array',
    ];

    /**
     * Get the template assigned to this config.
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(LandingPageTemplate::class, 'landing_page_template_id');
    }

    /**
     * Get the resolved color scheme (school overrides > template preset defaults).
     *
     * @return array{primary: string, secondary: string, accent: string, bg_mode: string}
     */
    public function getResolvedColorsAttribute(): array
    {
        $defaults = [
            'primary'   => '#1a56db',
            'secondary' => '#6b7280',
            'accent'    => '#f59e0b',
            'bg_mode'   => 'light',
        ];

        // If school has custom colors, use them
        if (!empty($this->color_scheme)) {
            return array_merge($defaults, $this->color_scheme);
        }

        // Fallback to first preset from template
        if ($this->template && !empty($this->template->color_presets)) {
            $firstPreset = $this->template->color_presets[0] ?? [];
            return array_merge($defaults, $firstPreset);
        }

        return $defaults;
    }

    /**
     * Get the resolved sections order (school overrides > template defaults).
     *
     * @return array<int, string>
     */
    public function getResolvedSectionsAttribute(): array
    {
        $defaults = ['hero', 'about', 'notices', 'events', 'gallery', 'contact'];

        if (!empty($this->sections_order)) {
            return $this->sections_order;
        }

        if ($this->template && !empty($this->template->default_sections)) {
            return $this->template->default_sections;
        }

        return $defaults;
    }

    /**
     * Check if school website is in full HTML template mode.
     */
    public function isTemplateMode(): bool
    {
        return $this->website_mode === 'template';
    }
}

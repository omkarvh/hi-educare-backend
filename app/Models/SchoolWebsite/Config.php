<?php

declare(strict_types=1);

namespace App\Models\SchoolWebsite;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Per-school website builder configuration (school_website_configs).
 */
class Config extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'school_website_configs';

    /** @var array<int, string> */
    protected $fillable = [
        'school_id',
        'is_enabled',
        'website_mode',
        'color_scheme',
        'typography',
        'favicon',
        'header_config',
        'footer_config',
        'social_links',
        'seo_config',
        'custom_css',
        'header_scripts',
        'footer_scripts',
        'enquiry_mode',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'is_enabled'    => 'boolean',
        'color_scheme'  => 'array',
        'typography'    => 'array',
        'header_config' => 'array',
        'footer_config' => 'array',
        'social_links'  => 'array',
        'seo_config'    => 'array',
    ];

    public function isBuilderMode(): bool
    {
        return $this->website_mode === 'builder';
    }

    public function isTemplateMode(): bool
    {
        return $this->website_mode === 'template';
    }

    /**
     * Resolved colour scheme with sane defaults.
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

        return !empty($this->color_scheme)
            ? array_merge($defaults, $this->color_scheme)
            : $defaults;
    }
}

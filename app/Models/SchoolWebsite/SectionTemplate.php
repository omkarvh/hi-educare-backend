<?php

declare(strict_types=1);

namespace App\Models\SchoolWebsite;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Global catalog of visual variants per section type
 * (school_website_section_templates). NOT school-scoped — shared/seeded.
 */
class SectionTemplate extends Model
{
    use HasFactory;

    protected $table = 'school_website_section_templates';

    /** @var array<int, string> */
    protected $fillable = [
        'section_type',
        'name',
        'slug',
        'preview_image',
        'blade_partial_path',
        'is_active',
        'sort_order',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForType(Builder $query, string $type): Builder
    {
        return $query->where('section_type', $type);
    }
}

<?php

declare(strict_types=1);

namespace App\Models\SchoolWebsite;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An ordered section within a page (school_website_sections).
 */
class Section extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'school_website_sections';

    /** @var array<int, string> */
    protected $fillable = [
        'school_id',
        'school_website_page_id',
        'section_template_id',
        'section_type',
        'sort_order',
        'is_visible',
        'content',
        'style_overrides',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'is_visible'      => 'boolean',
        'sort_order'      => 'integer',
        'content'         => 'array',
        'style_overrides' => 'array',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'school_website_page_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(SectionTemplate::class, 'section_template_id');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order');
    }
}

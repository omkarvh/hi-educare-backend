<?php

declare(strict_types=1);

namespace App\Models\SchoolWebsite;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A page in the per-school website builder (school_website_pages).
 * NOTE: distinct from App\Models\Page (the SaaS marketing pages).
 */
class Page extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'school_website_pages';

    /** @var array<int, string> */
    protected $fillable = [
        'school_id',
        'title',
        'slug',
        'type',
        'is_published',
        'sort_order',
        'show_in_nav',
        'nav_label',
        'seo_title',
        'seo_description',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'is_published' => 'boolean',
        'show_in_nav'  => 'boolean',
        'sort_order'   => 'integer',
    ];

    /**
     * Ordered sections composing this page.
     */
    public function sections(): HasMany
    {
        return $this->hasMany(Section::class, 'school_website_page_id')->orderBy('sort_order');
    }
}

<?php

declare(strict_types=1);

namespace App\Models\SchoolWebsite;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Hero-slider slide (school_website_slides).
 */
class Slide extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'school_website_slides';

    /** @var array<int, string> */
    protected $fillable = [
        'school_id',
        'image',
        'title',
        'subtitle',
        'cta_text',
        'cta_link',
        'sort_order',
        'is_active',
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
}

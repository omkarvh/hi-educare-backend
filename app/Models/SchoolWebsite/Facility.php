<?php

declare(strict_types=1);

namespace App\Models\SchoolWebsite;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Facility / feature entry (school_website_facilities).
 */
class Facility extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'school_website_facilities';

    /** @var array<int, string> */
    protected $fillable = [
        'school_id',
        'title',
        'description',
        'icon',
        'image',
        'sort_order',
        'is_published',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'is_published' => 'boolean',
        'sort_order'   => 'integer',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }
}

<?php

declare(strict_types=1);

namespace App\Models\SchoolWebsite;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * CBSE Mandatory Public Disclosure field (school_website_disclosures).
 */
class Disclosure extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'school_website_disclosures';

    /** @var array<int, string> */
    protected $fillable = [
        'school_id',
        'category',
        'field_key',
        'field_label',
        'value_type',
        'value',
        'sort_order',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function scopeCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }
}

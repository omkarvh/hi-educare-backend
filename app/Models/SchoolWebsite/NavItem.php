<?php

declare(strict_types=1);

namespace App\Models\SchoolWebsite;

use App\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Navigation item with optional parent for dropdowns (school_website_nav_items).
 */
class NavItem extends Model
{
    use HasFactory, BelongsToSchool;

    protected $table = 'school_website_nav_items';

    /** @var array<int, string> */
    protected $fillable = [
        'school_id',
        'parent_id',
        'label',
        'type',
        'target',
        'sort_order',
        'is_visible',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'is_visible' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(NavItem::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(NavItem::class, 'parent_id')->orderBy('sort_order');
    }
}

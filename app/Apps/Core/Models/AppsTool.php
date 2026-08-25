<?php

declare(strict_types=1);

namespace App\Apps\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

/**
 * AppsTool — Global registry of all Apps Center tools.
 *
 * This table is NOT school-scoped. It stores metadata for all tools
 * available across the platform. Role-based visibility is checked at runtime.
 *
 * @property int         $id
 * @property string      $key
 * @property string      $name
 * @property string|null $description
 * @property string      $category
 * @property string      $icon
 * @property string      $route
 * @property array       $roles_json
 * @property string      $status
 * @property bool        $is_new
 * @property bool        $is_popular
 * @property int         $sort_order
 */
class AppsTool extends Model
{
    protected $table = 'apps_tools_registry';

    protected $fillable = [
        'key',
        'name',
        'description',
        'category',
        'icon',
        'route',
        'roles_json',
        'status',
        'is_new',
        'is_popular',
        'sort_order',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'roles_json'  => 'array',
        'is_new'      => 'boolean',
        'is_popular'  => 'boolean',
        'sort_order'  => 'integer',
    ];

    /* ------------------------------------------------------------------
     | Mutators
     | ----------------------------------------------------------------*/

    /**
     * Normalise the category key on write.
     *
     * The gallery builds its filter pills from `config('apps.categories')` keys
     * and counts tools with `where('category', $key)`, so a category that does
     * not match a config key exactly makes the tool unreachable by every pill
     * AND drops it to the grey fallback styling. That is exactly how
     * `digital_whiteboard` ended up filed as "Academic" (capital A) and invisible
     * behind the Academic pill. Lower-casing and underscoring on write closes
     * the casing half of that hole; the gallery's orphan pill covers the rest.
     */
    public function setCategoryAttribute(?string $value): void
    {
        $this->attributes['category'] = $value === null
            ? null
            : str_replace(' ', '_', strtolower(trim($value)));
    }

    /* ------------------------------------------------------------------
     | Scopes
     | ----------------------------------------------------------------*/

    /**
     * Only active or beta tools (not disabled/coming_soon).
     */
    public function scopeAccessible(Builder $query): Builder
    {
        return $query->whereIn('status', ['active', 'beta']);
    }

    /**
     * Filter by category.
     */
    public function scopeCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    /**
     * Filter tools the given role can access.
     *
     * @param Builder $query
     * @param string  $role  Spatie role name
     */
    public function scopeForRole(Builder $query, string $role): Builder
    {
        return $query->whereJsonContains('roles_json', $role);
    }

    /* ------------------------------------------------------------------
     | Helpers
     | ----------------------------------------------------------------*/

    /**
     * Check if a specific role can access this tool.
     */
    public function isAccessibleByRole(string $role): bool
    {
        return in_array($role, $this->roles_json ?? [], true);
    }

    /**
     * Get the category display config.
     *
     * @return array{name: string, icon: string, color: string}|null
     */
    public function getCategoryConfig(): ?array
    {
        return config("apps.categories.{$this->category}");
    }

    /**
     * Get a human-readable badge label based on status flags.
     *
     * Popular outranks New deliberately. It used to sit last, so a tool flagged
     * both new and popular always rendered "New" — and since every live tool was
     * flagged new, "Popular" could not appear anywhere in the product. Proven
     * usage is also the stronger signal to a buyer than recency.
     */
    public function getBadge(): ?array
    {
        if ($this->status === 'coming_soon') {
            return ['label' => 'Coming Soon', 'class' => 'badge-secondary'];
        }
        if ($this->status === 'beta') {
            return ['label' => 'Beta', 'class' => 'badge-warning'];
        }
        if ($this->is_popular) {
            return ['label' => 'Popular', 'class' => 'badge-info'];
        }
        if ($this->is_new) {
            return ['label' => 'New', 'class' => 'badge-success'];
        }

        return null;
    }
}

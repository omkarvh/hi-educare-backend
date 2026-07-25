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
     */
    public function getBadge(): ?array
    {
        if ($this->status === 'coming_soon') {
            return ['label' => 'Coming Soon', 'class' => 'badge-secondary'];
        }
        if ($this->status === 'beta') {
            return ['label' => 'Beta', 'class' => 'badge-warning'];
        }
        if ($this->is_new) {
            return ['label' => 'New', 'class' => 'badge-success'];
        }
        if ($this->is_popular) {
            return ['label' => 'Popular', 'class' => 'badge-info'];
        }

        return null;
    }
}

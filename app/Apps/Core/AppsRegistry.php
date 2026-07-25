<?php

declare(strict_types=1);

namespace App\Apps\Core;

use App\Apps\Core\Models\AppsTool;
use Illuminate\Support\Collection;

/**
 * AppsRegistry — Service that queries the tools registry and returns
 * tools filtered by role, category, and status.
 */
class AppsRegistry
{
    /**
     * Get all tools, optionally filtered by role and/or category.
     *
     * @param string|null $role     Spatie role name to filter by
     * @param string|null $category Category key to filter by
     *
     * @return Collection<int, AppsTool>
     */
    public function getTools(?string $role = null, ?string $category = null): Collection
    {
        $query = AppsTool::orderBy('sort_order');

        if ($role !== null) {
            $query->forRole($role);
        }

        if ($category !== null) {
            $query->category($category);
        }

        return $query->get();
    }

    /**
     * Get only accessible tools (active + beta) for a given role.
     *
     * @param string      $role
     * @param string|null $category
     *
     * @return Collection<int, AppsTool>
     */
    public function getAccessibleTools(string $role, ?string $category = null): Collection
    {
        $query = AppsTool::accessible()
            ->forRole($role)
            ->orderBy('sort_order');

        if ($category !== null) {
            $query->category($category);
        }

        return $query->get();
    }

    /**
     * Get all tools grouped by category for the gallery view.
     * Includes coming_soon tools for display purposes.
     *
     * @param string $role
     *
     * @return Collection<string, Collection<int, AppsTool>>
     */
    public function getToolsGroupedByCategory(string $role): Collection
    {
        return AppsTool::forRole($role)
            ->orderByRaw("CASE WHEN status = 'coming_soon' THEN 1 ELSE 0 END")
            ->orderBy('sort_order')
            ->get()
            ->groupBy('category');
    }

    /**
     * Get all tools for the gallery (role-filtered), not grouped.
     *
     * @param string $role
     *
     * @return Collection<int, AppsTool>
     */
    public function getGalleryTools(string $role): Collection
    {
        return AppsTool::forRole($role)
            ->orderByRaw("CASE WHEN status = 'coming_soon' THEN 1 ELSE 0 END")
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Find a tool by its unique key.
     */
    public function findByKey(string $key): ?AppsTool
    {
        return AppsTool::where('key', $key)->first();
    }

    /**
     * Check if a tool is accessible by a specific role.
     */
    public function isToolAccessible(string $toolKey, string $role): bool
    {
        $tool = $this->findByKey($toolKey);

        if ($tool === null) {
            return false;
        }

        return in_array($tool->status, ['active', 'beta'], true)
            && $tool->isAccessibleByRole($role);
    }

    /**
     * Get all available categories from config.
     *
     * @return array<string, array{name: string, icon: string, color: string}>
     */
    public function getCategories(): array
    {
        return config('apps.categories', []);
    }
}

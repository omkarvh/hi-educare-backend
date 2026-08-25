<?php

declare(strict_types=1);

namespace App\Services\ErpMap;

use App\Support\MenuRoutePermissions;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;

/**
 * "What can I do?" — the curated action shortlist, filtered to one viewer.
 *
 * THE SPLIT THAT MATTERS: the words are curated (config/erp_map.php `actions`),
 * the filtering is derived. An earlier design generated the phrases from the 213
 * permission names via a verb lexicon; measured against the real table that
 * yields ~120 usable phrases, 13 identical "View dashboard" rows and several
 * like "Manage promote", because a permission list describes what the system
 * checks, not what a person is trying to do. So a human writes twenty labels
 * once, and everything else — who sees which — comes from the code.
 *
 * An action survives three filters:
 *   1. Its route still resolves (a renamed route drops the action rather than
 *      rendering a dead button; erp:map-doctor reports it).
 *   2. The school owns the module it belongs to.
 *   3. The viewer holds the permission that GATES THAT ROUTE — read from the
 *      route table via MenuRoutePermissions, not from a hand-copied string, so
 *      this cannot drift from what the screen actually enforces. The config may
 *      override with an explicit `permission` for the few screens that
 *      authorize inside the controller, where the route table reads as open.
 */
class ActionCatalog
{
    /** Actions the signed-in user can perform. */
    public function forUser($user): array
    {
        $school = $user?->school;

        return $this->resolve(
            fn (array $permissions) => $this->userAllows($user, $permissions),
            $school
        );
    }

    /**
     * Actions a given ROLE can perform, for the "I am a…" preview.
     *
     * Entitlements still resolve against the viewer's school, matching
     * ErpMapService::forRole().
     */
    public function forRole(int $roleId, $school): array
    {
        $role = Role::find($roleId);

        if (!$role) {
            return [];
        }

        // Resolve the role's permission names once rather than per action.
        $held = $role->permissions->pluck('name')->flip();

        return $this->resolve(
            fn (array $permissions) => empty($permissions)
                || (bool) collect($permissions)->first(fn ($p) => $held->has($p)),
            $school
        );
    }

    /**
     * @param  callable(list<string>): bool  $allows  Given the permissions gating a
     *         route (OR semantics, empty = ungated), may this viewer pass?
     * @return list<array{label: string, url: string, icon: string}>
     */
    private function resolve(callable $allows, $school): array
    {
        $routePermissions = MenuRoutePermissions::map();
        $out = [];

        foreach ((array) config('erp_map.actions', []) as $action) {
            $routeName = $action['route'] ?? null;

            if (!$routeName || !Route::has($routeName)) {
                continue;
            }

            $moduleKey = $action['module'] ?? null;
            if ($moduleKey && !$this->moduleEnabled($school, $moduleKey)) {
                continue;
            }

            // Explicit override wins, but only where it was declared — the route
            // table is the default precisely so these stay rare and visible.
            $required = isset($action['permission'])
                ? [(string) $action['permission']]
                : ($routePermissions[$routeName] ?? []);

            if (!$allows($required)) {
                continue;
            }

            $out[] = [
                'label' => (string) ($action['label'] ?? ''),
                'icon' => (string) ($action['icon'] ?? 'fas fa-bolt'),
                'url' => route($routeName),
            ];
        }

        return $out;
    }

    /** OR semantics across the permissions gating a route; ungated passes. */
    private function userAllows($user, array $permissions): bool
    {
        if (!$user) {
            return false;
        }

        if (empty($permissions)) {
            return true;
        }

        foreach ($permissions as $permission) {
            if ($user->can($permission)) {
                return true;
            }
        }

        return false;
    }

    private function moduleEnabled($school, string $moduleKey): bool
    {
        try {
            return (bool) $school?->isModuleEnabled($moduleKey);
        } catch (\Throwable $e) {
            return false;
        }
    }
}

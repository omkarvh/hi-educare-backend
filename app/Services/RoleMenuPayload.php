<?php

namespace App\Services;

use App\Models\RoleMenuStructure;
use App\Services\TerminologyService;
use App\Support\AdminMenuCache;
use App\Support\MenuRoutePermissions;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;

/**
 * Builds the DB-driven, per-role school menu payload.
 *
 * Extracted from BuildMenuListener so it has two consumers sharing one source
 * of truth:
 *   - BuildMenuListener::renderRoleMenu()  — the sidebar
 *   - DashboardController::buildQuickActions() — the action-card catalog on
 *     the drawer-style dashboards (Action V2/V3), which previously duplicated
 *     a hand-curated subset and drifted out of sync with the sidebar.
 *
 * Payload shape: a flat ordered list where each entry is either a header
 * string or an item array ['text', 'icon', 'route'] optionally carrying a
 * nested 'submenu' list of the same shape. Module visibility (plan features,
 * school-disabled, superadmin-restricted) is already applied, and the result
 * is cached per role + module-visibility signature.
 *
 * TERMINOLOGY: the cached payload always holds CANONICAL ENGLISH labels, and the
 * per-school vocabulary (Class -> Year, ...) is applied on the way OUT of the
 * cache — see localizePayload(). This is load-bearing, not stylistic: the cache
 * key is role + module signature and is NOT scoped to a school (see
 * AdminMenuCache::payloadKey), so two schools sharing a role and plan share one
 * cached payload. Baking a school's vocabulary into that entry would serve
 * school A's "Years" to school B. Localizing after the cache also keeps the key
 * space from multiplying by the number of distinct vocabularies, and leaves the
 * existing invalidation semantics untouched.
 */
class RoleMenuPayload
{
    /**
     * The ordered menu payload for the user's primary role (empty if none).
     */
    public function forUser($user): array
    {
        $primaryRole = $user->roles->first();

        if (! $primaryRole) {
            return [];
        }

        return $this->forRole((int) $primaryRole->id, $user->school);
    }

    /**
     * The ordered menu payload for an ARBITRARY role, evaluated against one
     * school's entitlements.
     *
     * Extracted from forUser() so the ERP Navigator's role switcher ("what does
     * a teacher see?") can render another role's map without impersonating
     * anyone. The build itself was always pure — this only widens who may ask.
     *
     * The school argument is deliberately explicit rather than taken from the
     * role: roles are global, entitlements are per-school, and a preview must
     * be evaluated against the VIEWER's school. That also means a preview can
     * never reveal a module the school has not bought — plan features,
     * disabled_modules and restricted_modules all still apply.
     *
     * @param  int  $roleId  Spatie role id.
     * @param  \App\Models\School|null  $school  The school whose entitlements apply.
     */
    public function forRole(int $roleId, $school): array
    {
        // Module visibility inputs — folded into the cache key so a plan/module
        // change automatically produces a fresh entry (no explicit invalidation).
        $planFeatures = is_array($school?->plan?->features) ? $school->plan->features : [];
        $disabledModules = is_array($school?->disabled_modules) ? $school->disabled_modules : [];
        $restrictedModules = is_array($school?->restricted_modules) ? $school->restricted_modules : [];

        $signature = md5(json_encode([$planFeatures, $disabledModules, $restrictedModules]));
        $key = AdminMenuCache::payloadKey($roleId, $signature);

        $builder = fn () => $this->buildRoleMenuPayload($roleId, $planFeatures, $disabledModules, $restrictedModules);

        try {
            $payload = Cache::remember($key, now()->addHour(), $builder);
        } catch (\Throwable $e) {
            // Cache store unavailable — build directly so the menu still renders.
            $payload = $builder();
        }

        // Applied per-request, outside the cache — see the class docblock.
        return $this->localizePayload($payload);
    }

    /**
     * Apply the current school's academic vocabulary to a canonical-English
     * payload, walking headers, items and nested submenus.
     *
     * Returns the payload unchanged — by identity — whenever the vocabulary is
     * canonical English, which is the flag-off default and the common case, so
     * this costs a single array-map over ~40 visible entries and nothing else.
     */
    private function localizePayload(array $payload): array
    {
        try {
            $terminology = app(TerminologyService::class);

            return array_map(fn ($entry) => $this->localizeEntry($entry, $terminology), $payload);
        } catch (\Throwable $e) {
            // A vocabulary failure must never cost the user their navigation.
            return $payload;
        }
    }

    /** @param string|array $entry A header string, or an item array. */
    private function localizeEntry($entry, TerminologyService $terminology)
    {
        // Header rows are bare strings.
        if (is_string($entry)) {
            return $terminology->localize($entry);
        }

        if (!is_array($entry)) {
            return $entry;
        }

        if (isset($entry['text']) && is_string($entry['text'])) {
            $entry['text'] = $terminology->localize($entry['text']);
        }

        if (isset($entry['submenu']) && is_array($entry['submenu'])) {
            $entry['submenu'] = array_map(
                fn ($child) => $this->localizeEntry($child, $terminology),
                $entry['submenu']
            );
        }

        return $entry;
    }

    /**
     * Builds the flat role-menu payload (pure: no per-request state).
     */
    private function buildRoleMenuPayload(int $primaryRoleId, array $planFeatures, array $disabledModules, array $restrictedModules): array
    {
        $moduleConfig = config('modules', []);

        // Fetch all menu structure items for the role at once.
        $menuStructure = RoleMenuStructure::with('menuItem')
            ->where('role_id', $primaryRoleId)
            ->orderBy('order')
            ->get();

        // --- PERMISSION-DERIVED FALLBACK ---------------------------------
        // The sidebar is normally driven purely by role_menu_structure, which
        // ONLY the superadmin Menu Builder writes. A role created from
        // School > Roles therefore has no layout at all, and its users get an
        // empty sidebar (and an empty dashboard action catalog) no matter how
        // many permissions were ticked. When that happens, borrow a populated
        // role's layout and keep only the entries this role can actually
        // reach, so a new role is usable the moment it is created. A superadmin
        // can still curate it afterwards in the Menu Builder — the moment real
        // rows exist for the role, they win.
        $heldPermissions = null;
        if ($menuStructure->isEmpty()) {
            $templateRoleId = $this->fallbackTemplateRoleId($primaryRoleId);
            if (!$templateRoleId) {
                return [];
            }

            $heldPermissions = Role::find($primaryRoleId)?->permissions->pluck('name')->all() ?? [];

            $menuStructure = RoleMenuStructure::with('menuItem')
                ->where('role_id', $templateRoleId)
                ->orderBy('order')
                ->get();
        }

        // Group the items by their parent_id for easy lookup.
        $groupedItems = $menuStructure->groupBy('parent_id');

        // Get the top-level items (where parent_id is null).
        $topLevelItems = $groupedItems->get(null);

        $payload = [];
        if ($topLevelItems) {
            foreach ($topLevelItems as $item) {
                $menuArray = $this->buildMenuItem($item, $groupedItems, $payload, $planFeatures, $disabledModules, $restrictedModules, $moduleConfig, $heldPermissions);
                if ($menuArray) {
                    $payload[] = $menuArray;
                }
            }
        }

        return $payload;
    }

    /**
     * The role whose menu layout is borrowed when a role has none of its own.
     *
     * Prefers school_admin (the widest, hand-curated layout, so the filtered
     * result keeps sensible headers and ordering) and otherwise falls back to
     * whichever role has the most rows.
     */
    private function fallbackTemplateRoleId(int $excludeRoleId): ?int
    {
        $adminRoleId = Role::where('name', 'school_admin')->where('guard_name', 'web')->value('id');

        if ($adminRoleId
            && $adminRoleId != $excludeRoleId
            && RoleMenuStructure::where('role_id', $adminRoleId)->exists()) {
            return (int) $adminRoleId;
        }

        $richest = RoleMenuStructure::where('role_id', '!=', $excludeRoleId)
            ->groupBy('role_id')
            ->orderByRaw('COUNT(*) DESC')
            ->value('role_id');

        return $richest ? (int) $richest : null;
    }

    /**
     * Recursively builds a single menu item and its children.
     *
     * Header items append themselves (and their visible children) directly to
     * $payload, mirroring the previous direct-to-$event behaviour; regular items
     * return their array for the caller to append.
     *
     * @param list<string>|null $heldPermissions Non-null only on the borrowed-layout
     *        fallback path, where every leaf is additionally filtered against the
     *        permissions the role actually holds.
     */
    private function buildMenuItem($item, $groupedItems, array &$payload, $planFeatures, $disabledModules, $restrictedModules, $moduleConfig, ?array $heldPermissions = null)
    {
        if (!$item || !$item->menuItem) {
            return null;
        }

        // --- MODULE FILTERING LOGIC ---
        $moduleKey = $item->menuItem->module_key;
        if ($moduleKey) {
            $isCore = $moduleConfig[$moduleKey]['is_core'] ?? false;

            if (!$isCore) {
                // Check Plan Permissions
                $inPlan = in_array($moduleKey, $planFeatures);
                // Check School Preferences
                $isDisabled = in_array($moduleKey, $disabledModules);
                // Check SuperAdmin Restrictions
                $isRestricted = in_array($moduleKey, $restrictedModules);

                if (!$inPlan || $isDisabled || $isRestricted) {
                    return null; // Skip this item
                }
            }
        }

        // If it's a header, we add it directly and then add its children.
        if ($item->menuItem->is_header) {
            // Check if ANY child is visible before adding the header
            $children = $groupedItems->get($item->id);
            $visibleChildren = [];
            if ($children) {
                foreach ($children as $child) {
                    $childArray = $this->buildMenuItem($child, $groupedItems, $payload, $planFeatures, $disabledModules, $restrictedModules, $moduleConfig, $heldPermissions);
                    if ($childArray) {
                        $visibleChildren[] = $childArray;
                    }
                }
            }

            if (!empty($visibleChildren)) {
                $payload[] = $item->menuItem->name; // Add the header text.
                foreach ($visibleChildren as $vc) {
                    $payload[] = $vc;
                }
            }

            return null;
        }

        // If it's a regular menu item, build its array.
        $menuArray = [
            'text'  => $item->menuItem->name,
            'icon'  => $item->menuItem->icon,
            'route' => $item->menuItem->route,
        ];

        // Check if this item has children in our grouped collection.
        $children = $groupedItems->get($item->id);
        if ($children) {
            $submenu = [];
            foreach ($children as $child) {
                // Recursively build the submenu item.
                $submenuItem = $this->buildMenuItem($child, $groupedItems, $payload, $planFeatures, $disabledModules, $restrictedModules, $moduleConfig, $heldPermissions);
                if ($submenuItem) {
                    $submenu[] = $submenuItem;
                }
            }

            if (!empty($submenu)) {
                $menuArray['submenu'] = $submenu;
                unset($menuArray['route']); // Parents with submenus shouldn't have a route.

                return $menuArray;
            }

            // If it has children but none are visible, and it doesn't have a route itself, hide it
            if (empty($menuArray['route'])) {
                return null;
            }
        }

        // Leaf item (or a parent whose children were all filtered out but which
        // still has a route of its own). On the borrowed-layout fallback path,
        // keep it only if the role can actually reach the screen behind it.
        if ($heldPermissions !== null && !MenuRoutePermissions::allows($menuArray['route'] ?? null, $heldPermissions)) {
            return null;
        }

        return $menuArray;
    }
}

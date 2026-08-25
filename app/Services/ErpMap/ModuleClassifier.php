<?php

declare(strict_types=1);

namespace App\Services\ErpMap;

use App\Models\MasterMenuItem;
use App\Support\MenuRoutePermissions;

/**
 * Resolves a menu screen to the module it belongs to.
 *
 * This exists to kill a specific class of bug. The Command Center dashboard
 * used to classify its Ecosystem Hub tiles by string-matching the sidebar
 * SECTION NAME ("if it contains 'fee' it is finance…") against a hand-written
 * priority list of ~50 screen labels. Its own comments record the outcome: a
 * stale or misspelled key "silently fails to rank", which is how Reports,
 * Certificates, Apps Center and Biometric all quietly disappeared from the
 * featured grid. Nothing announced the breakage because nothing could.
 *
 * So classification here is derived, in four steps, strongest signal first:
 *
 *   1. master_menu_items.module_key — authoritative, and already populated for
 *      255 of 274 screens because every module migration sets it.
 *   2. Route-name prefix (config/erp_map.php `route_prefixes`) — covers the
 *      remaining tail, nearly all of which are module dashboard rows seeded
 *      before module_key existed.
 *   3. The permission gating the route. Permissions are named
 *      `module.object.verb`, so the first segment of whatever
 *      MenuRoutePermissions found on the route table is a strong hint. Fully
 *      automatic: a new module's permission names classify its screens with no
 *      edit anywhere.
 *   4. The synthetic fallback module, so an unknown screen is still REACHABLE
 *      (it lands under "System & Settings") rather than vanishing.
 *
 * Step 4 is the important one. The failure mode being designed out is not
 * "a screen is in the wrong group" — it is "a screen is in no group and
 * therefore invisible". `php artisan erp:map-doctor` reports everything that
 * reaches step 4 so the tail gets fixed deliberately.
 */
class ModuleClassifier
{
    /** @var array<string, string>|null route name => module_key, from master_menu_items */
    private ?array $routeModuleKeys = null;

    /** @var array<string, string>|null route prefix => module key, longest first */
    private ?array $routePrefixes = null;

    /** @var array<string, array>|null module key => registry entry (real + synthetic) */
    private ?array $modules = null;

    /**
     * The module a screen belongs to. Always returns a key present in
     * modules() — never null, never an unknown key.
     */
    public function classify(?string $routeName): string
    {
        return $this->classifyWithSource($routeName)['key'];
    }

    /**
     * As classify(), but also reports WHICH signal decided.
     *
     * This distinction is not cosmetic: a screen can legitimately end up in the
     * fallback module because a route prefix deliberately put it there
     * (school.settings.* -> system), which is correct and needs no attention.
     * Only `source: fallback` means nothing matched at all. Without this,
     * erp:map-doctor cannot tell a deliberate mapping from a genuine gap, and
     * reports nine false positives — a check nobody can trust.
     *
     * @return array{key: string, source: 'menu_key'|'route_prefix'|'permission'|'fallback'}
     */
    public function classifyWithSource(?string $routeName): array
    {
        $fallback = (string) config('erp_map.fallback_module', 'system');

        if (!$routeName) {
            return ['key' => $fallback, 'source' => 'fallback'];
        }

        $signals = [
            'menu_key' => $this->fromMenuItem($routeName),
            'route_prefix' => $this->fromRoutePrefix($routeName),
            'permission' => $this->fromPermission($routeName),
        ];

        foreach ($signals as $source => $candidate) {
            if ($candidate !== null && isset($this->modules()[$candidate])) {
                return ['key' => $candidate, 'source' => $source];
            }
        }

        return ['key' => $fallback, 'source' => 'fallback'];
    }

    /** Signal 1 — the module_key the module's own migration wrote. */
    private function fromMenuItem(string $routeName): ?string
    {
        if ($this->routeModuleKeys === null) {
            // Ordered so that when two menu rows share a route (a rename that
            // left both), the row carrying a module_key wins over a null one.
            $this->routeModuleKeys = MasterMenuItem::query()
                ->whereNotNull('route')
                ->whereNotNull('module_key')
                ->pluck('module_key', 'route')
                ->all();
        }

        return $this->routeModuleKeys[$routeName] ?? null;
    }

    /** Signal 2 — longest matching route-name prefix. */
    private function fromRoutePrefix(string $routeName): ?string
    {
        if ($this->routePrefixes === null) {
            $prefixes = (array) config('erp_map.route_prefixes', []);
            // Longest first so a specific prefix beats a general one.
            uksort($prefixes, fn ($a, $b) => strlen($b) <=> strlen($a));
            $this->routePrefixes = $prefixes;
        }

        foreach ($this->routePrefixes as $prefix => $moduleKey) {
            if (str_starts_with($routeName, $prefix)) {
                return $moduleKey;
            }
        }

        return null;
    }

    /**
     * Signal 3 — the first segment of the permission gating this route.
     *
     * MenuRoutePermissions introspects the live route table, so this needs no
     * maintenance: ship a module with `yourmodule.thing.manage` on its routes
     * and its screens classify themselves.
     */
    private function fromPermission(string $routeName): ?string
    {
        $permissions = MenuRoutePermissions::map()[$routeName] ?? [];
        if (empty($permissions)) {
            return null;
        }

        $segment = explode('.', (string) $permissions[0])[0] ?? '';
        if ($segment === '') {
            return null;
        }

        $aliases = (array) config('erp_map.permission_aliases', []);

        return $aliases[$segment] ?? $segment;
    }

    /**
     * The full module registry the Navigator renders: the real, gateable
     * modules from config/modules.php plus the synthetic ones that group
     * cross-cutting screens belonging to no sellable module.
     *
     * Synthetic modules are deliberately NOT in config/modules.php: every key
     * there is read by School::isModuleEnabled() and becomes something a plan
     * can sell and a school can switch off. "System & Settings" is neither.
     *
     * @return array<string, array{name: string, icon: string, suite: string, description: ?string, synthetic: bool}>
     */
    public function modules(): array
    {
        if ($this->modules !== null) {
            return $this->modules;
        }

        $normalize = function (array $entry, bool $synthetic): array {
            return [
                'name' => $entry['name'] ?? '',
                'icon' => $entry['icon'] ?? 'fas fa-th-large',
                'suite' => $entry['suite'] ?? 'admin',
                'description' => $entry['description'] ?? null,
                'is_core' => (bool) ($entry['is_core'] ?? false),
                'synthetic' => $synthetic,
            ];
        };

        $modules = [];

        foreach ((array) config('modules', []) as $key => $entry) {
            if (is_array($entry)) {
                $modules[$key] = $normalize($entry, false);
            }
        }

        foreach ((array) config('erp_map.synthetic_modules', []) as $key => $entry) {
            if (is_array($entry)) {
                $modules[$key] = $normalize($entry, true);
            }
        }

        return $this->modules = $modules;
    }
}

<?php

declare(strict_types=1);

namespace App\Services\ErpMap;

use App\Services\RoleMenuPayload;
use Illuminate\Support\Facades\Route;

/**
 * Builds the ERP Navigator payload: suites -> modules -> screens.
 *
 * THE INVENTORY IS DERIVED, NEVER LISTED. The set of screens comes from
 * RoleMenuPayload::forUser(), which is the same source the sidebar renders
 * from and which has already applied, in order: plan features, the school's
 * disabled_modules, the superadmin's restricted_modules, and — for roles with
 * no curated layout — the permissions the role actually holds.
 *
 * Two consequences worth stating plainly:
 *
 *   - The Navigator can never advertise a screen the user cannot open. It is
 *     not re-implementing visibility; it is re-presenting an already-filtered
 *     list. Any gate added upstream applies here for free.
 *   - A new module appears here the moment its menu migration runs. There is
 *     no catalog to update, which is the whole point of the design.
 *
 * NO CACHE OF ITS OWN — deliberately. RoleMenuPayload is already cached on
 * (role id + module-visibility signature), and the work this class adds on top
 * is a few hundred array operations plus one 286-row lookup. Adding a second
 * cache would mean a second invalidation contract to keep correct, for no
 * measurable gain. The per-request statics in ModuleClassifier cover the
 * repeated lookups.
 */
class ErpMapService
{
    public function __construct(
        private readonly RoleMenuPayload $menu,
        private readonly ModuleClassifier $classifier,
    ) {
    }

    /**
     * The map for the signed-in user's own role.
     *
     * @return array{
     *     suites: list<array>,
     *     stats: array{screens: int, modules: int, suites: int},
     *     unreachable: list<string>
     * }
     */
    public function forUser($user): array
    {
        return $this->build($this->menu->forUser($user));
    }

    /**
     * The map for an arbitrary role, evaluated against one school's
     * entitlements — the "what does a teacher see?" switcher.
     *
     * A preview can never show more than the school owns: plan features and
     * disabled/restricted modules are applied inside RoleMenuPayload against
     * the school passed here, not against the previewed role.
     *
     * @param  int  $roleId  Spatie role id.
     * @param  \App\Models\School|null  $school  The viewer's school.
     */
    public function forRole(int $roleId, $school): array
    {
        return $this->build($this->menu->forRole($roleId, $school));
    }

    /** @param array $payload A RoleMenuPayload result. */
    private function build(array $payload): array
    {
        // Reset: one request may build several maps (own role + a preview), and
        // an instance-level accumulator would otherwise carry misses across them.
        $this->unreachable = [];

        $screens = $this->flatten($payload);

        // Group screens under the module that owns them.
        $byModule = [];
        foreach ($screens as $screen) {
            $byModule[$this->classifier->classify($screen['route'])][] = $screen;
        }

        $registry = $this->classifier->modules();
        $suiteDefs = (array) config('erp_map.suites', []);

        // Assemble modules into their suites. Only modules that actually have a
        // visible screen are rendered — a module the school cannot use must not
        // appear as an empty card advertising something it did not buy.
        $bySuite = [];
        $meta = [];
        foreach ($byModule as $moduleKey => $moduleScreens) {
            $entry = $registry[$moduleKey] ?? null;
            if (!$entry) {
                continue;
            }

            $suiteKey = isset($suiteDefs[$entry['suite']]) ? $entry['suite'] : 'admin';

            // Kept for the connection graph, which needs to label a neighbour
            // without walking back through the suite structure.
            $meta[$moduleKey] = [
                'key' => $moduleKey,
                'name' => $entry['name'],
                'icon' => $entry['icon'],
                'tone' => $suiteDefs[$suiteKey]['tone'] ?? 'slate',
            ];

            $bySuite[$suiteKey][] = [
                'key' => $moduleKey,
                'name' => $entry['name'],
                'icon' => $entry['icon'],
                'description' => $entry['description'],
                'is_core' => $entry['is_core'],
                'synthetic' => $entry['synthetic'],
                'screen_count' => count($moduleScreens),
                'screens' => $moduleScreens,
            ];
        }

        // Resolve the curated edge list against what is actually visible here.
        $connections = $this->connections(array_keys($meta), $meta);

        foreach ($bySuite as $suiteKey => $modules) {
            foreach ($modules as $i => $module) {
                $bySuite[$suiteKey][$i]['connections'] = $connections[$module['key']] ?? [];
            }
        }

        $suites = [];
        foreach ($suiteDefs as $key => $def) {
            $modules = $bySuite[$key] ?? [];
            if (empty($modules)) {
                continue;
            }

            // Biggest module first, then alphabetically — so a suite opens on
            // its substantial modules rather than on whatever seeded first.
            usort($modules, function ($a, $b) {
                return [$b['screen_count'], $a['name']] <=> [$a['screen_count'], $b['name']];
            });

            $suites[] = [
                'key' => $key,
                'label' => $def['label'] ?? ucfirst($key),
                'icon' => $def['icon'] ?? 'fas fa-th-large',
                'tone' => $def['tone'] ?? 'slate',
                'blurb' => $def['blurb'] ?? null,
                'order' => (int) ($def['order'] ?? 99),
                'module_count' => count($modules),
                'screen_count' => array_sum(array_column($modules, 'screen_count')),
                'modules' => $modules,
            ];
        }

        usort($suites, fn ($a, $b) => $a['order'] <=> $b['order']);

        // Hubs offered first in the "how it connects" view: the configured spine,
        // narrowed to modules present in THIS map and actually having neighbours.
        $spine = array_values(array_filter(
            (array) config('erp_map.spine', []),
            fn ($key) => !empty($connections[$key])
        ));

        // A narrow role may hold connections without holding any spine module —
        // a receptionist sees Front Office <-> Lead Management and nothing else.
        // Offer the best-connected modules instead of hiding the diagram, so the
        // panel disappears only when there is genuinely nothing to draw.
        if (empty($spine) && !empty($connections)) {
            $counts = array_map('count', $connections);
            arsort($counts);
            $spine = array_slice(array_keys($counts), 0, 3);
        }

        return [
            'suites' => $suites,
            'stats' => [
                'screens' => count($screens),
                'modules' => array_sum(array_column($suites, 'module_count')),
                'suites' => count($suites),
                'connections' => (int) (array_sum(array_map('count', $connections)) / 2),
            ],
            'connections' => $connections,
            'modules' => $meta,
            'spine' => $spine,
            'unreachable' => $this->unreachable,
        ];
    }

    /**
     * Resolve the curated edge list (config/erp_map.php `edges`) against the
     * modules visible in this particular map.
     *
     * Edges are undirected and stored once, so each is expanded into both
     * adjacency lists here. An edge naming a module the school has not bought,
     * or that this role cannot see, is dropped rather than rendered as a dead
     * link — the graph must never advertise something the viewer has no way to
     * reach. An edge naming a key that exists in no registry at all is a typo,
     * and is likewise dropped (erp:map-doctor is what reports it).
     *
     * @param  list<string>  $visible  Module keys present in this map.
     * @param  array<string, array{key: string, name: string, icon: string, tone: string}>  $meta
     * @return array<string, list<array{key: string, name: string, icon: string, tone: string, label: string}>>
     */
    private function connections(array $visible, array $meta): array
    {
        $visibleSet = array_flip($visible);
        $out = [];
        $seen = [];

        foreach ((array) config('erp_map.edges', []) as $edge) {
            if (!is_array($edge) || count($edge) < 2) {
                continue;
            }

            [$a, $b] = $edge;
            $label = (string) ($edge[2] ?? '');

            if ($a === $b || !isset($visibleSet[$a], $visibleSet[$b])) {
                continue;
            }

            // A duplicated edge (same pair declared twice) must not double the
            // neighbour list; keep the first label.
            $pair = $a < $b ? "$a|$b" : "$b|$a";
            if (isset($seen[$pair])) {
                continue;
            }
            $seen[$pair] = true;

            foreach ([[$a, $b], [$b, $a]] as [$from, $to]) {
                $out[$from][] = [
                    'key' => $to,
                    'name' => $meta[$to]['name'],
                    'icon' => $meta[$to]['icon'],
                    'tone' => $meta[$to]['tone'],
                    'label' => $label,
                ];
            }
        }

        foreach ($out as $key => $list) {
            usort($list, fn ($x, $y) => strcmp($x['name'], $y['name']));
            $out[$key] = $list;
        }

        return $out;
    }

    /** @var list<string> Route names on a visible menu row that no longer resolve. */
    private array $unreachable = [];

    /**
     * Flatten the role menu payload to leaf screens.
     *
     * The payload is a flat ordered list mixing header strings with item
     * arrays, where an item may carry a nested `submenu` of the same shape.
     * Only leaves with a resolvable route are screens; parents that exist
     * purely to hold a submenu are containers and are dropped.
     *
     * @return list<array{text: string, icon: string, route: string, url: string, section: string}>
     */
    private function flatten(array $payload, string $section = 'General'): array
    {
        $screens = [];

        foreach ($payload as $entry) {
            // Header rows are bare strings and retitle everything after them.
            if (is_string($entry)) {
                $section = $entry;
                continue;
            }

            if (!is_array($entry)) {
                continue;
            }

            if (!empty($entry['submenu']) && is_array($entry['submenu'])) {
                // A parent's own label is the better section name for its children.
                $childSection = $entry['text'] ?? $section;
                $screens = array_merge($screens, $this->flatten($entry['submenu'], $childSection));

                // A parent with a submenu has had its own route unset upstream,
                // but guard anyway rather than assume.
                if (empty($entry['route'])) {
                    continue;
                }
            }

            $routeName = $entry['route'] ?? null;
            if (!$routeName || !is_string($routeName)) {
                continue;
            }

            // A menu row can outlive the route behind it (a rename that missed
            // the master_menu_items row). The Command Center dashboard calls
            // route() on these unguarded and 500s; here the screen is skipped
            // and recorded for `erp:map-doctor` to report.
            if (!Route::has($routeName)) {
                $this->unreachable[] = $routeName;
                continue;
            }

            $screens[] = [
                'text' => (string) ($entry['text'] ?? ''),
                'icon' => (string) ($entry['icon'] ?? 'fas fa-circle'),
                'route' => $routeName,
                'url' => route($routeName),
                'section' => $section,
            ];
        }

        return $screens;
    }
}

<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use App\Services\ErpMap\JourneyStatus;
use App\Services\ErpMap\ModuleClassifier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Route;

/**
 * Drift guard for the ERP Navigator (School > Explore).
 *
 * THE POINT OF THIS COMMAND. The Navigator derives almost everything from live
 * tables, so a new module appears in it the moment its menu migration runs —
 * with no edit anywhere. Two things are NOT derivable and are hand-written in
 * config: the one-line module descriptions, and the connection edges. The
 * failure mode being designed out is not "the map is wrong", it is:
 *
 *     we shipped Gate Pass six months ago and the map still says nothing
 *     about it, and nobody noticed
 *
 * That is solved by making the gap loud, not by automating harder. Run this
 * before cutting a release; a new module then announces itself instead of
 * quietly going missing.
 *
 *   php artisan erp:map-doctor            # report; exits non-zero on ERRORs
 *   php artisan erp:map-doctor --strict   # also exit non-zero on WARNINGs
 *
 * ERROR   = broken. A typo'd module key, a menu row pointing at a route that no
 *           longer exists, a journey step naming a sentinel nobody implemented.
 *           These silently degrade the page today.
 * WARNING = needs a human decision. A module with no description or no edges is
 *           not broken, it is undocumented — usually because it shipped after
 *           the last time anyone looked at this file.
 *
 * DELIBERATELY NOT CHECKED: "permissions with no screen behind them". Most of
 * the 200-odd permissions gate an action (create/edit/delete), not a menu entry,
 * so that check reports ~150 findings every run and trains everyone to ignore
 * the command. A check nobody reads is worse than no check.
 *
 * @see docs/erp-navigator-plan.md §3c
 */
class ErpMapDoctor extends Command
{
    protected $signature = 'erp:map-doctor
        {--strict : Exit non-zero when warnings are found, not just errors}';

    protected $description = 'Audit the ERP Navigator map for drift (unclassified screens, missing descriptions, stale keys).';

    /** @var list<array{level: string, check: string, detail: string}> */
    private array $findings = [];

    public function handle(ModuleClassifier $classifier, JourneyStatus $journey): int
    {
        $this->info('Auditing the ERP Navigator map...');
        $this->newLine();

        $modules = $classifier->modules();
        $suites = (array) config('erp_map.suites', []);

        $this->checkRegistry($modules, $suites);
        $this->checkMenuRows($classifier, $modules);
        $this->checkEdges($modules);
        $this->checkJourney($modules, $journey);
        $this->checkActions($modules);

        return $this->report();
    }

    /** config/modules.php + the synthetic modules: descriptions, suites, fallback. */
    private function checkRegistry(array $modules, array $suites): void
    {
        foreach ($modules as $key => $module) {
            if (blank($module['description'])) {
                $this->warn_("no description", "{$key} — add one to " . ($module['synthetic'] ? 'config/erp_map.php synthetic_modules' : 'config/modules.php'));
            }

            if (!isset($suites[$module['suite']])) {
                $this->error_('unknown suite', "{$key} declares suite '{$module['suite']}', which is not defined in config/erp_map.php");
            }
        }

        // The fallback must exist, or an unclassifiable screen vanishes instead
        // of landing somewhere visible.
        $fallback = (string) config('erp_map.fallback_module', '');
        if (!isset($modules[$fallback])) {
            $this->error_('bad fallback', "erp_map.fallback_module is '{$fallback}', which is not a known module");
        }

        // A suite with no module never renders; usually a leftover after a rename.
        $used = array_column($modules, 'suite');
        foreach (array_keys($suites) as $suiteKey) {
            if (!in_array($suiteKey, $used, true)) {
                $this->warn_('empty suite', "{$suiteKey} — no module is assigned to it");
            }
        }
    }

    /** master_menu_items: dead routes, duplicates, and screens nothing can classify. */
    private function checkMenuRows(ModuleClassifier $classifier, array $modules): void
    {
        $rows = MasterMenuItem::query()
            ->where('is_header', 0)
            ->whereNotNull('route')
            ->get(['id', 'name', 'route', 'module_key']);

        $fallback = (string) config('erp_map.fallback_module', 'system');
        $seenRoutes = [];

        foreach ($rows as $row) {
            if (!Route::has($row->route)) {
                $this->error_('dead menu route', "\"{$row->name}\" points at {$row->route}, which no longer exists");
                continue;
            }

            if (isset($seenRoutes[$row->route])) {
                $this->warn_('duplicate route', "{$row->route} is on more than one menu row (\"{$seenRoutes[$row->route]}\" and \"{$row->name}\") — classification picks one");
            }
            $seenRoutes[$row->route] = $row->name;

            // Only a `fallback` SOURCE is a gap. Landing on the fallback module
            // via a deliberate route prefix (school.settings.* -> system) is the
            // intended answer, not drift.
            if ($classifier->classifyWithSource($row->route)['source'] === 'fallback') {
                $this->warn_('unclassified screen', "\"{$row->name}\" ({$row->route}) matched no signal and fell back to '{$fallback}' — set module_key or add a route prefix");
            }

            if ($row->module_key !== null && !isset($modules[$row->module_key])) {
                $this->error_('unknown module_key', "\"{$row->name}\" has module_key '{$row->module_key}', which is in no registry");
            }
        }

        // A palette row in nobody's menu is unreachable from every sidebar.
        $orphans = MasterMenuItem::query()
            ->where('is_header', 0)
            ->whereNotNull('route')
            ->whereNotIn('id', RoleMenuStructure::query()->select('master_menu_item_id'))
            ->get(['name', 'route']);

        foreach ($orphans as $orphan) {
            $this->warn_('orphan menu row', "\"{$orphan->name}\" ({$orphan->route}) is in no role's menu — unreachable from any sidebar");
        }
    }

    /** config/erp_map.php edges: typos, duplicates, missing labels, islands. */
    private function checkEdges(array $modules): void
    {
        $edges = (array) config('erp_map.edges', []);
        $seen = [];
        $connected = [];

        foreach ($edges as $i => $edge) {
            if (!is_array($edge) || count($edge) < 2) {
                $this->error_('malformed edge', "edge #{$i} is not [module_a, module_b, label]");
                continue;
            }

            [$a, $b] = $edge;
            $label = (string) ($edge[2] ?? '');

            foreach ([$a, $b] as $key) {
                if (!isset($modules[$key])) {
                    $this->error_('unknown edge module', "edge [{$a} — {$b}] names '{$key}', which is in no registry");
                }
            }

            if ($a === $b) {
                $this->error_('self edge', "edge #{$i} links '{$a}' to itself");
                continue;
            }

            if (blank($label)) {
                $this->warn_('edge has no label', "[{$a} — {$b}] — the card shows a bare chip with no explanation");
            }

            $pair = $a < $b ? "{$a}|{$b}" : "{$b}|{$a}";
            if (isset($seen[$pair])) {
                $this->warn_('duplicate edge', "[{$a} — {$b}] is declared more than once");
            }
            $seen[$pair] = true;

            $connected[$a] = true;
            $connected[$b] = true;
        }

        // An island is almost always a module that shipped after the last time
        // anyone thought about the graph.
        foreach ($modules as $key => $module) {
            if ($module['synthetic'] ?? false) {
                continue; // synthetic buckets are not workflow participants
            }
            if (!isset($connected[$key])) {
                $this->warn_('module has no connections', "{$key} ({$module['name']}) appears in no edge — decide what it connects to");
            }
        }

        // Spine hubs are offered first; a stale key there means a dead default.
        foreach ((array) config('erp_map.spine', []) as $key) {
            if (!isset($modules[$key])) {
                $this->error_('unknown spine module', "spine names '{$key}', which is in no registry");
            }
        }
    }

    /** config/erp_map.php journey: routes, sentinels, module gates. */
    private function checkJourney(array $modules, JourneyStatus $journey): void
    {
        $known = $journey->knownSentinels();

        foreach ((array) config('erp_map.journey', []) as $i => $step) {
            $label = $step['label'] ?? "step #{$i}";

            if (!Route::has($step['route'] ?? '')) {
                $this->error_('journey dead route', "\"{$label}\" points at " . ($step['route'] ?? '(none)') . ", which no longer exists — the step is silently dropped");
            }

            foreach ((array) ($step['required'] ?? []) as $sentinel) {
                if (!in_array($sentinel, $known, true)) {
                    $this->error_('unknown sentinel', "\"{$label}\" requires {$sentinel}, which JourneyStatus cannot resolve — the step reads \"not done\" forever");
                }
            }

            $moduleKey = $step['module'] ?? null;
            if ($moduleKey !== null && !isset($modules[$moduleKey])) {
                $this->error_('journey unknown module', "\"{$label}\" gates on module '{$moduleKey}', which is in no registry — the step never renders");
            }
        }
    }

    /** config/erp_map.php actions: routes, module gates, explicit permissions. */
    private function checkActions(array $modules): void
    {
        $known = \Spatie\Permission\Models\Permission::query()->pluck('name')->flip();
        $reachable = 0;

        foreach ((array) config('erp_map.actions', []) as $i => $action) {
            $label = $action['label'] ?? "action #{$i}";

            if (!Route::has($action['route'] ?? '')) {
                $this->error_('action dead route', "\"{$label}\" points at " . ($action['route'] ?? '(none)') . ", which no longer exists — the action is silently dropped");
                continue;
            }

            $reachable++;

            $moduleKey = $action['module'] ?? null;
            if ($moduleKey !== null && !isset($modules[$moduleKey])) {
                $this->error_('action unknown module', "\"{$label}\" gates on module '{$moduleKey}', which is in no registry — the action never renders");
            }

            // An explicit permission is an override of the route table, so a
            // typo here silently hides the action from everyone.
            if (isset($action['permission']) && !$known->has($action['permission'])) {
                $this->error_('action unknown permission', "\"{$label}\" requires '{$action['permission']}', which is not a real permission — nobody will ever see it");
            }

            if (blank($action['label'] ?? null)) {
                $this->warn_('action has no label', "action #{$i} renders as an empty chip");
            }
        }

        // The panel is the answer to "what can I do?"; an empty one is a bug.
        if ($reachable === 0) {
            $this->warn_('no actions', 'config/erp_map.php declares no reachable actions — the "What can I do?" panel never renders');
        }
    }

    private function error_(string $check, string $detail): void
    {
        $this->findings[] = ['level' => 'ERROR', 'check' => $check, 'detail' => $detail];
    }

    private function warn_(string $check, string $detail): void
    {
        $this->findings[] = ['level' => 'WARN', 'check' => $check, 'detail' => $detail];
    }

    private function report(): int
    {
        if (empty($this->findings)) {
            $this->info('No drift found — the map agrees with the code, the menu and the config.');

            return self::SUCCESS;
        }

        $errors = array_values(array_filter($this->findings, fn ($f) => $f['level'] === 'ERROR'));
        $warnings = array_values(array_filter($this->findings, fn ($f) => $f['level'] === 'WARN'));

        foreach ([['ERRORS', $errors], ['WARNINGS', $warnings]] as [$heading, $set]) {
            if (empty($set)) {
                continue;
            }

            $this->line('');
            $heading === 'ERRORS' ? $this->error("  {$heading} (" . count($set) . ')') : $this->warn("  {$heading} (" . count($set) . ')');
            $this->line('');

            // Grouped by check so a run reads as "3 modules need descriptions",
            // not as 3 unrelated lines.
            $grouped = [];
            foreach ($set as $finding) {
                $grouped[$finding['check']][] = $finding['detail'];
            }

            foreach ($grouped as $check => $details) {
                $this->line("  <options=bold>{$check}</> (" . count($details) . ')');
                foreach ($details as $detail) {
                    $this->line("    • {$detail}");
                }
                $this->line('');
            }
        }

        $this->line(sprintf(
            '  %d error(s), %d warning(s).',
            count($errors),
            count($warnings)
        ));

        if (!empty($errors)) {
            return self::FAILURE;
        }

        if ($this->option('strict') && !empty($warnings)) {
            $this->line('  --strict: failing on warnings.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}

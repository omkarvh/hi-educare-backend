<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\Plan;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Register the Compliance & Governance module: permissions, the sidebar group,
 * and backfill the module into every existing plan so current customers get the
 * add-on rather than a locked page.
 *
 *   Compliance & Governance            (top-level, in MANAGEMENT)
 *     ├─ Compliance Overview           readiness scores + alerts (shell in P0)
 *     ├─ Compliance Packs              install/uninstall country/board packs
 *     └─ Field Settings                show/hide/require/relabel any field
 */
return new class extends Migration
{
    private const MODULE = 'compliance';
    private const GROUP  = 'Compliance & Governance';

    private const PERMISSIONS = ['compliance.view', 'compliance.manage'];

    /** Ordered children: name => [route, icon]. */
    private array $children = [
        'Compliance Overview' => ['route' => 'school.compliance.dashboard',    'icon' => 'fas fa-fw fa-tachometer-alt'],
        'Compliance Packs'    => ['route' => 'school.compliance.packs.index',  'icon' => 'fas fa-fw fa-box-open'],
        'Field Settings'      => ['route' => 'school.compliance.fields.index', 'icon' => 'fas fa-fw fa-sliders-h'],
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Permissions — school_admin gets both by default.
        foreach (self::PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name]);
        }
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo(self::PERMISSIONS);
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Backfill the module into every existing plan.
        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (!in_array(self::MODULE, $features, true)) {
                $features[] = self::MODULE;
                $plan->features = $features;
                $plan->save();
            }
        }

        // 3. Menu master items.
        $group = MasterMenuItem::firstOrCreate(
            ['name' => self::GROUP],
            ['route' => null, 'module_key' => self::MODULE, 'icon' => 'fas fa-fw fa-shield-alt', 'is_header' => false]
        );
        $group->update(['module_key' => self::MODULE, 'icon' => 'fas fa-fw fa-shield-alt']);

        $childItems = [];
        foreach ($this->children as $name => $def) {
            $item = MasterMenuItem::firstOrCreate(
                ['route' => $def['route']],
                ['name' => $name, 'module_key' => self::MODULE, 'icon' => $def['icon'], 'is_header' => false]
            );
            $item->update(['name' => $name, 'module_key' => self::MODULE, 'icon' => $def['icon']]);
            $childItems[$name] = $item;
        }

        // 4. Attach to school_admin under the MANAGEMENT header (append at end).
        $managementHeaderId = MasterMenuItem::where('name', 'MANAGEMENT')->where('is_header', true)->value('id');

        foreach (Role::where('name', 'school_admin')->get() as $role) {
            $parentRow = $managementHeaderId
                ? RoleMenuStructure::where('role_id', $role->id)
                    ->where('master_menu_item_id', $managementHeaderId)
                    ->whereNull('parent_id')->first()
                : null;
            $parentId = $parentRow?->id;

            $order = (int) RoleMenuStructure::where('role_id', $role->id)
                ->where('parent_id', $parentId)->max('order') + 1;

            $groupRow = RoleMenuStructure::firstOrCreate(
                ['role_id' => $role->id, 'master_menu_item_id' => $group->id, 'parent_id' => $parentId],
                ['order' => $order]
            );

            $childOrder = 1;
            foreach ($childItems as $item) {
                RoleMenuStructure::firstOrCreate(
                    ['role_id' => $role->id, 'master_menu_item_id' => $item->id, 'parent_id' => $groupRow->id],
                    ['order' => $childOrder]
                );
                $childOrder++;
            }
        }
    }

    public function down(): void
    {
        // Menu
        $routes = array_column($this->children, 'route');
        $itemIds = MasterMenuItem::whereIn('route', $routes)->pluck('id');
        $group = MasterMenuItem::where('name', self::GROUP)->whereNull('route')->first();
        if ($group) {
            $itemIds = $itemIds->push($group->id);
        }
        RoleMenuStructure::whereIn('master_menu_item_id', $itemIds)->delete();
        MasterMenuItem::whereIn('id', $itemIds)->delete();

        // Plans
        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (in_array(self::MODULE, $features, true)) {
                $plan->features = array_values(array_diff($features, [self::MODULE]));
                $plan->save();
            }
        }

        // Permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', self::PERMISSIONS)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

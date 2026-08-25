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
 * Promote the school website out of Settings & Billing into its own sidebar
 * group, and give it its own permission and module key.
 *
 * The module ships a section builder, a template gallery, multi-page CMS, hero
 * slides, facilities, testimonials, navigation, CBSE mandatory disclosure and
 * public enquiry forms — ten admin screens reachable from ONE link filed
 * between "Payment Gateway" and "Module Settings", which reads to a buyer as a
 * preference rather than the product schools pay an agency for. It becomes:
 *
 *   School Website               (top of MANAGEMENT, above Front Office —
 *     ├─ Website Overview         website → enquiry → admission is the funnel)
 *     ├─ Pages
 *     ├─ Hero Slides
 *     ├─ Facilities
 *     ├─ Testimonials
 *     ├─ Navigation Menu
 *     ├─ CBSE Disclosure
 *     ├─ Website Templates
 *     ├─ Design & Settings
 *     └─ Website (Full HTML)      (the advanced raw-HTML escape hatch, demoted
 *                                  into the group so the duplicate top-level
 *                                  entry stops reading as two rival features)
 *
 * Three things change beyond the menu:
 *
 *   1. `website.manage` — until now every website route required
 *      `settings.school.manage`, the same permission as Payment Gateway, SMTP
 *      credentials and Telegram tokens. Delegating the news ticker to the
 *      office/PR staff meant handing over the school's gateway keys. Routes
 *      accept either permission, so no existing admin loses access.
 *   2. `module_key = website` — a real, sellable add-on. Non-core in
 *      config/modules.php, so a plan can withhold it.
 *   3. Every plan that exists today is backfilled with `website`, so no school
 *      with a live site loses it. Only NEW plans can omit the module.
 *
 * The existing "Website Builder" row is RENAMED and RE-PARENTED rather than
 * replaced: that keeps each role's row and frees the old position, and a group
 * must never share a name with a child (MasterMenuSeeder looks items up by name).
 */
return new class extends Migration
{
    private const GROUP = 'School Website';
    private const MODULE = 'website';
    private const PERMISSION = 'website.manage';

    /** Ordered: name => [route, icon]. The first two already exist as rows. */
    private array $children = [
        'Website Overview'     => ['route' => 'school.website.dashboard',          'icon' => 'fas fa-fw fa-tachometer-alt'],
        'Pages'                => ['route' => 'school.website.pages.index',        'icon' => 'fas fa-fw fa-file-alt'],
        'Hero Slides'          => ['route' => 'school.website.slides.index',       'icon' => 'fas fa-fw fa-images'],
        'Facilities'           => ['route' => 'school.website.facilities.index',   'icon' => 'fas fa-fw fa-swimmer'],
        'Testimonials'         => ['route' => 'school.website.testimonials.index', 'icon' => 'fas fa-fw fa-quote-left'],
        'Navigation Menu'      => ['route' => 'school.website.nav.index',          'icon' => 'fas fa-fw fa-bars'],
        'CBSE Disclosure'      => ['route' => 'school.website.disclosure.edit',    'icon' => 'fas fa-fw fa-clipboard-check'],
        'Website Templates'    => ['route' => 'school.website.templates.index',    'icon' => 'fas fa-fw fa-magic'],
        'Design & Settings'    => ['route' => 'school.website.settings.edit',      'icon' => 'fas fa-fw fa-paint-brush'],
        'Website (Full HTML)'  => ['route' => 'school.landing-page.index',         'icon' => 'fas fa-fw fa-code'],
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Permission. Only school_admin gets it by default — the point is
        //    that it CAN now be granted to someone else, not that it is.
        Permission::firstOrCreate(['name' => self::PERMISSION]);
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo(self::PERMISSION);
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Backfill the module into every existing plan so no live site goes
        //    dark the moment `module:website` starts being enforced.
        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (!in_array(self::MODULE, $features, true)) {
                $features[] = self::MODULE;
                $plan->features = $features;
                $plan->save();
            }
        }

        // 3. Rename the two existing leaves before creating the group, so the
        //    group's name is free and both rows survive with their role links.
        MasterMenuItem::where('route', 'school.website.dashboard')
            ->update(['name' => 'Website Overview', 'module_key' => self::MODULE, 'icon' => $this->children['Website Overview']['icon']]);

        MasterMenuItem::where('route', 'school.landing-page.index')
            ->update(['name' => 'Website (Full HTML)', 'module_key' => self::MODULE, 'icon' => $this->children['Website (Full HTML)']['icon']]);

        $group = MasterMenuItem::firstOrCreate(
            ['name' => self::GROUP],
            ['route' => null, 'module_key' => self::MODULE, 'icon' => 'fas fa-fw fa-globe', 'is_header' => false]
        );
        $group->update(['module_key' => self::MODULE, 'icon' => 'fas fa-fw fa-globe']);

        $childItems = [];
        foreach ($this->children as $name => $def) {
            $item = MasterMenuItem::where('route', $def['route'])->first();
            if ($item) {
                $item->update(['module_key' => self::MODULE]);
            } else {
                $item = MasterMenuItem::create([
                    'name'       => $name,
                    'route'      => $def['route'],
                    'module_key' => self::MODULE,
                    'icon'       => $def['icon'],
                    'is_header'  => false,
                ]);
            }
            $childItems[$name] = $item;
        }

        // 4. Roles that already reached the website keep it; nobody else gains
        //    a module they cannot open. Both legacy entry points count, since a
        //    role may have had only the Full-HTML page.
        $seedIds = [$childItems['Website Overview']->id, $childItems['Website (Full HTML)']->id];
        $roleIds = RoleMenuStructure::whereIn('master_menu_item_id', $seedIds)
            ->distinct()->pluck('role_id');

        $managementHeaderId = MasterMenuItem::where('name', 'MANAGEMENT')->where('is_header', true)->value('id');
        $frontOfficeId = MasterMenuItem::where('name', 'Front Office')->value('id');

        foreach ($roleIds as $roleId) {
            // Anchor directly ABOVE Front Office; fall back to the top of the
            // MANAGEMENT header, then to top level.
            $anchor = $frontOfficeId
                ? RoleMenuStructure::where('role_id', $roleId)->where('master_menu_item_id', $frontOfficeId)->first()
                : null;

            if ($anchor) {
                $parentId = $anchor->parent_id;
                $order = $anchor->order;
                RoleMenuStructure::where('role_id', $roleId)
                    ->where('parent_id', $parentId)
                    ->where('order', '>=', $order)
                    ->increment('order');
            } else {
                $parentId = $managementHeaderId
                    ? optional(
                        RoleMenuStructure::where('role_id', $roleId)
                            ->where('master_menu_item_id', $managementHeaderId)
                            ->whereNull('parent_id')->first()
                    )->id
                    : null;
                $order = 1;
                RoleMenuStructure::where('role_id', $roleId)
                    ->where('parent_id', $parentId)
                    ->increment('order');
            }

            $groupRow = RoleMenuStructure::firstOrCreate(
                ['role_id' => $roleId, 'master_menu_item_id' => $group->id, 'parent_id' => $parentId],
                ['order' => $order]
            );

            $childOrder = 1;
            foreach ($childItems as $item) {
                $existing = RoleMenuStructure::where('role_id', $roleId)
                    ->where('master_menu_item_id', $item->id)
                    ->first();

                if ($existing) {
                    $existing->parent_id = $groupRow->id;
                    $existing->order = $childOrder;
                    $existing->save();
                } else {
                    RoleMenuStructure::create([
                        'role_id'             => $roleId,
                        'master_menu_item_id' => $item->id,
                        'parent_id'           => $groupRow->id,
                        'order'               => $childOrder,
                    ]);
                }
                $childOrder++;
            }
        }
    }

    public function down(): void
    {
        $group = MasterMenuItem::where('name', self::GROUP)->whereNull('route')->first();
        $settingsGroupId = MasterMenuItem::where('name', 'Settings & Billing')->value('id');

        // Send the two original leaves back under Settings & Billing.
        $keepRoutes = ['school.website.dashboard', 'school.landing-page.index'];
        foreach (MasterMenuItem::whereIn('route', $keepRoutes)->get() as $item) {
            foreach (RoleMenuStructure::where('master_menu_item_id', $item->id)->get() as $row) {
                $settingsRow = $settingsGroupId
                    ? RoleMenuStructure::where('role_id', $row->role_id)
                        ->where('master_menu_item_id', $settingsGroupId)->first()
                    : null;

                $row->parent_id = $settingsRow?->id;
                $row->order = (int) RoleMenuStructure::where('role_id', $row->role_id)
                    ->where('parent_id', $settingsRow?->id)
                    ->where('id', '!=', $row->id)->max('order') + 1;
                $row->save();
            }
            $item->update(['module_key' => null]);
        }
        MasterMenuItem::where('route', 'school.website.dashboard')->update(['name' => 'Website Builder', 'icon' => 'fas fa-fw fa-globe']);

        // Drop the group and the eight pages this migration introduced.
        $newRoutes = array_values(array_diff(array_column($this->children, 'route'), $keepRoutes));
        $newItemIds = MasterMenuItem::whereIn('route', $newRoutes)->pluck('id');
        if ($group) {
            $newItemIds = $newItemIds->push($group->id);
        }
        RoleMenuStructure::whereIn('master_menu_item_id', $newItemIds)->delete();
        MasterMenuItem::whereIn('id', $newItemIds)->delete();

        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (in_array(self::MODULE, $features, true)) {
                $plan->features = array_values(array_diff($features, [self::MODULE]));
                $plan->save();
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::where('name', self::PERMISSION)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

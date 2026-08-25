<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * CCTV Slice 2 — the permissions the class-scoped surfaces need, plus the two
 * new sidebar children.
 *
 *   cctv.view.own   → teacher. Deferred out of Slice 1 on purpose: it is
 *                     meaningless until a camera carries a school_class_id,
 *                     which the 140000 migration just added. A teacher with
 *                     this (and WITHOUT the blanket cctv.view) sees only the
 *                     cameras assigned to classes/sections they teach.
 *   cctv.manage     → school_admin. Edit camera CCTV settings — class
 *                     assignment, location/zone, and the parent-viewing flags.
 *                     Split from cctv.view so "may watch" never implies "may
 *                     open the school up to parents".
 *   cctv.logs.view  → school_admin. Read the access log. Separate because the
 *                     log is itself sensitive — it reveals which staff watched
 *                     which room and when.
 *
 * The menu items ship in the SAME migration as their routes go live. AdminLTE's
 * HrefFilter resolves menu route names with an unguarded route() call, so a menu
 * row pointing at a route that does not exist yet 500s the whole sidebar — the
 * lesson from Slice 1/T1.
 */
return new class extends Migration
{
    private array $permissions = [
        'cctv.view.own',
        'cctv.manage',
        'cctv.logs.view',
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($this->permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo(['cctv.manage', 'cctv.logs.view']);
        }
        if ($teacher = Role::where('name', 'teacher')->first()) {
            // Class-scoped viewing only. Deliberately NOT cctv.view, which is
            // the whole-school grant.
            $teacher->givePermissionTo('cctv.view.own');
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // --- Sidebar children under the existing "CCTV" group. -------------
        $cameras = MasterMenuItem::firstOrCreate(
            ['route' => 'school.cctv.cameras.index'],
            ['name' => 'CCTV Cameras', 'module_key' => 'cctv', 'icon' => 'fas fa-fw fa-video', 'is_header' => false]
        );

        $logs = MasterMenuItem::firstOrCreate(
            ['route' => 'school.cctv.logs.index'],
            ['name' => 'CCTV Access Log', 'module_key' => 'cctv', 'icon' => 'fas fa-fw fa-user-clock', 'is_header' => false]
        );

        $group = MasterMenuItem::where('name', 'CCTV')->whereNull('route')->first();
        if (!$group) {
            return; // Slice 1 migration has not run — nothing to hang these off.
        }

        $role = Role::where('name', 'school_admin')->first();
        if (!$role) {
            return;
        }

        $groupStructure = RoleMenuStructure::where('role_id', $role->id)
            ->where('master_menu_item_id', $group->id)
            ->first();

        if (!$groupStructure) {
            return;
        }

        RoleMenuStructure::firstOrCreate(
            [
                'role_id'             => $role->id,
                'master_menu_item_id' => $cameras->id,
                'parent_id'           => $groupStructure->id,
            ],
            ['order' => 2]
        );

        RoleMenuStructure::firstOrCreate(
            [
                'role_id'             => $role->id,
                'master_menu_item_id' => $logs->id,
                'parent_id'           => $groupStructure->id,
            ],
            ['order' => 3]
        );
    }

    public function down(): void
    {
        $itemIds = MasterMenuItem::whereIn('route', [
            'school.cctv.cameras.index',
            'school.cctv.logs.index',
        ])->pluck('id');

        RoleMenuStructure::whereIn('master_menu_item_id', $itemIds)->delete();
        MasterMenuItem::whereIn('id', $itemIds)->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->permissions)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

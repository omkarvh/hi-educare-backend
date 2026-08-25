<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

/**
 * Sidebar entry for the gate terminal (P3 of docs/gate-pass-module-plan.md).
 *
 * Attached only for roles that actually stand at a gate — school_admin, receptionist and
 * security. A class teacher holds `gatepass.view` but has no business opening the terminal,
 * so the item is not put in front of them.
 *
 * Idempotent; mirrors 2026_08_02_190000.
 */
return new class extends Migration
{
    private const ROLES = ['school_admin', 'receptionist', 'security'];

    public function up(): void
    {
        $item = MasterMenuItem::firstOrCreate(
            ['route' => 'school.front-office.gate-passes.gate'],
            [
                'name' => 'Gate Terminal',
                'module_key' => 'front_office',
                'icon' => 'fas fa-fw fa-qrcode',
                'is_header' => false,
            ]
        );

        $parent = MasterMenuItem::where('name', 'Front Office')->first();
        if (! $parent) {
            return;
        }

        foreach (self::ROLES as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if (! $role) {
                continue;
            }

            $parentStructure = RoleMenuStructure::where('role_id', $role->id)
                ->where('master_menu_item_id', $parent->id)
                ->first();
            if (! $parentStructure) {
                continue;
            }

            RoleMenuStructure::firstOrCreate(
                [
                    'role_id' => $role->id,
                    'master_menu_item_id' => $item->id,
                    'parent_id' => $parentStructure->id,
                ],
                [
                    'order' => (int) RoleMenuStructure::where('role_id', $role->id)
                        ->where('parent_id', $parentStructure->id)
                        ->max('order') + 1,
                ]
            );
        }
    }

    public function down(): void
    {
        if ($item = MasterMenuItem::where('route', 'school.front-office.gate-passes.gate')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }
    }
};

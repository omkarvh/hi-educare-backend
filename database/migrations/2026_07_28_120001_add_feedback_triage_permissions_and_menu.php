<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Feedback & Surveys — P2 wiring.
 *   1. Permissions feedback.triage (manage the board) + feedback.assign (own to
 *      others), granted to school_admin.
 *   2. "Feedback Triage" menu child under the existing "Surveys & Feedback" group.
 */
return new class extends Migration
{
    private array $permissions = ['feedback.triage', 'feedback.assign'];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        foreach ($this->permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->permissions);
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $parent = MasterMenuItem::firstOrCreate(
            ['name' => 'Surveys & Feedback'],
            ['route' => null, 'module_key' => 'survey', 'icon' => 'fas fa-fw fa-poll', 'is_header' => false]
        );

        $child = MasterMenuItem::firstOrCreate(
            ['route' => 'school.feedback.index'],
            ['name' => 'Feedback Triage', 'module_key' => 'survey', 'icon' => 'fas fa-fw fa-clipboard-list', 'is_header' => false]
        );

        // Attach under the group for roles that already have the parent group.
        foreach (RoleMenuStructure::where('master_menu_item_id', $parent->id)->get() as $parentStructure) {
            RoleMenuStructure::firstOrCreate(
                [
                    'role_id'             => $parentStructure->role_id,
                    'master_menu_item_id' => $child->id,
                    'parent_id'           => $parentStructure->id,
                ],
                [
                    'order' => (int) RoleMenuStructure::where('role_id', $parentStructure->role_id)
                        ->where('parent_id', $parentStructure->id)->max('order') + 1,
                ]
            );
        }
    }

    public function down(): void
    {
        if ($child = MasterMenuItem::where('route', 'school.feedback.index')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $child->id)->delete();
            $child->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->permissions)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

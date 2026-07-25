<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Spatie\Permission\Models\Role;

class HealthRecordsMenuSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create the MasterMenuItem for Health Records
        $masterItem = MasterMenuItem::firstOrCreate(
            ['name' => 'Health Records'],
            [
                'route'      => 'school.student-health.index',
                'icon'       => 'fas fa-fw fa-heartbeat',
                'module_key' => 'health_records',
                'is_header'  => false,
            ]
        );

        // 2. Find the "Student Information" Parent Menu Item
        // In the existing system, it's a top level menu item. Let's find its ID.
        // Wait, "students" might be a parent item. Let's see how it was done in the listener.
        // The listener used addIn('students', ...).
        // Actually, the new DB-driven menu uses MasterMenuItem.
        $studentParent = MasterMenuItem::where('name', 'Student Information')->first();

        // 3. Assign to roles
        $roleNames = ['school_admin', 'teacher'];

        foreach ($roleNames as $roleName) {
            $role = Role::where('name', $roleName)->first();
            if (!$role) {
                continue;
            }

            // Check if already exists to avoid duplicates
            $exists = RoleMenuStructure::where('role_id', $role->id)
                ->where('master_menu_item_id', $masterItem->id)
                ->exists();

            if (!$exists) {
                $roleParentStructure = null;
                if ($studentParent) {
                    $roleParentStructure = RoleMenuStructure::where('role_id', $role->id)
                        ->where('master_menu_item_id', $studentParent->id)
                        ->first();
                }

                $maxOrder = 0;
                if ($roleParentStructure) {
                     $maxOrder = RoleMenuStructure::where('role_id', $role->id)
                        ->where('parent_id', $roleParentStructure->id)
                        ->max('order') ?? 0;
                }
                
                RoleMenuStructure::create([
                    'role_id'            => $role->id,
                    'master_menu_item_id' => $masterItem->id,
                    'parent_id'          => $roleParentStructure ? $roleParentStructure->id : null,
                    'order'              => $maxOrder + 1,
                ]);
            }
        }
    }
}

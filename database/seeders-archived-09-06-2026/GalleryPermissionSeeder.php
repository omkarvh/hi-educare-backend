<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class GalleryPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // --- DEFINE GALLERY PERMISSIONS ---
        $permissions = [
            'gallery.manage',
            'gallery.view',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // --- ASSIGN PERMISSIONS TO ROLES ---

        // SCHOOL ADMIN — full access
        $adminRole = Role::firstOrCreate(['name' => 'school_admin']);
        $adminRole->givePermissionTo($permissions);

        // TEACHER — view only
        $teacherRole = Role::firstOrCreate(['name' => 'teacher']);
        $teacherRole->givePermissionTo(['gallery.view']);
    }
}

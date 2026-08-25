<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Student photo update from the staff app.
 *
 * Two-tier, mirroring fees.due / qr_attendance.own:
 *   - student.photo.update      → whole-school; granted to school_admin.
 *   - student.photo.update.own  → own allotted sections only; granted to teacher.
 *
 * Both permissions are created so an admin can freely assign them to any other
 * role/user from the role editor. Idempotent.
 */
return new class extends Migration
{
    private string $all = 'student.photo.update';
    private string $own = 'student.photo.update.own';

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::firstOrCreate(['name' => $this->all]);
        Permission::firstOrCreate(['name' => $this->own]);

        // Default grants: admin = whole school, teacher = own classes.
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->all);
        }
        if ($teacher = Role::where('name', 'teacher')->first()) {
            $teacher->givePermissionTo($this->own);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::where('name', $this->all)->delete();
        Permission::where('name', $this->own)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

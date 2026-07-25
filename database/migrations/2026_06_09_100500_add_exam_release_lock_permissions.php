<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Adds the release/lock-layer permissions for the Offline Exam enhancement.
 * Backfills them onto roles/users that already manage the relevant area so no
 * existing admin loses access, and guarantees school_admin has all of them.
 */
return new class extends Migration
{
    /** new permission => existing permission it is backfilled from */
    private array $map = [
        'exam.admit_card.manage'   => 'exam.setup.manage',
        'exam.admit_card.override' => 'exam.setup.manage',
        'exam.result.publish'      => 'exam.marksheet.generate',
        'exam.result.public'       => 'exam.marksheet.generate',
        'exam.marks.lock'          => 'exam.marks.entry',
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (array_keys($this->map) as $name) {
            Permission::firstOrCreate(['name' => $name]);
        }

        // Backfill onto whoever already holds the source permission.
        foreach ($this->map as $new => $source) {
            $sourcePerm = Permission::where('name', $source)->first();
            if (!$sourcePerm) {
                continue;
            }
            foreach ($sourcePerm->roles as $role) {
                $role->givePermissionTo($new);
            }
            foreach ($sourcePerm->users as $user) {
                $user->givePermissionTo($new);
            }
        }

        // School admin always gets everything.
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo(array_keys($this->map));
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', array_keys($this->map))->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

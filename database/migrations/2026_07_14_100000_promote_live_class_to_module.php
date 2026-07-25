<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Promote Live Classes from a Study Center sub-feature into its own module.
 *
 * Non-breaking for existing installs:
 *  - creates the granular live_class.* permissions and grants them to the roles
 *    that currently hold the legacy `study.live_class.manage` permission;
 *  - adds the `live_class` module to every plan that already includes
 *    `study_center`, so no school loses access when the route gate flips from
 *    module:study_center to module:live_class.
 *
 * The legacy `study.live_class.manage` permission is intentionally kept as an
 * alias (controllers still honour it) so custom roles keep working.
 */
return new class extends Migration
{
    private array $granular = [
        'live_class.view',
        'live_class.manage_own',
        'live_class.manage_all',
        'live_class.settings',
        'live_class.reports',
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Ensure the granular permissions exist (guard === 'web' matches the app default).
        foreach ($this->granular as $name) {
            Permission::firstOrCreate(['name' => $name]);
        }

        // 2. Grant to roles based on the legacy permission holders.
        $legacy = Permission::where('name', 'study.live_class.manage')->first();
        $legacyRoleIds = $legacy ? $legacy->roles()->pluck('id')->all() : [];

        foreach (Role::all() as $role) {
            $isAdmin = $role->name === 'school_admin';
            $holdsLegacy = in_array($role->id, $legacyRoleIds, true);

            if ($isAdmin) {
                // Full control including provider settings & reports.
                $role->givePermissionTo($this->granular);
            } elseif ($holdsLegacy) {
                // Teacher-level: see + manage own classes + view attendance reports.
                $role->givePermissionTo(['live_class.view', 'live_class.manage_own', 'live_class.reports']);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 3. Add the live_class module to every plan that already has study_center.
        foreach (DB::table('plans')->get() as $plan) {
            $features = json_decode((string) $plan->features, true);
            if (! is_array($features)) {
                continue;
            }
            if (in_array('study_center', $features, true) && ! in_array('live_class', $features, true)) {
                $features[] = 'live_class';
                DB::table('plans')->where('id', $plan->id)->update([
                    'features' => json_encode(array_values($features)),
                ]);
            }
        }
    }

    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Remove live_class from plan features.
        foreach (DB::table('plans')->get() as $plan) {
            $features = json_decode((string) $plan->features, true);
            if (! is_array($features)) {
                continue;
            }
            if (in_array('live_class', $features, true)) {
                $features = array_values(array_filter($features, fn ($f) => $f !== 'live_class'));
                DB::table('plans')->where('id', $plan->id)->update([
                    'features' => json_encode($features),
                ]);
            }
        }

        // Drop the granular permissions (legacy study.live_class.manage stays).
        Permission::whereIn('name', $this->granular)->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

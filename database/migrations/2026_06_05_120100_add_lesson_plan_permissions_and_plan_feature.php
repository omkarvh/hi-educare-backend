<?php

declare(strict_types=1);

use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Phase 0 foundation wiring for the Lesson Planner module:
 *   1. Permissions + role grants (admin/principal get all; teacher gets the
 *      authoring/coverage/report subset scoped to their own allotment).
 *   2. Adds the `lesson_plan` module key to every plan's feature list.
 *
 * The sidebar menu is intentionally NOT seeded here — its items point at routes
 * that do not exist until Phase 1, and seeding dangling routes breaks menu
 * rendering (lesson learned from the PTM rollout). The menu group ships in the
 * Phase 1 migration once the routes exist.
 */
return new class extends Migration
{
    private array $permissions = [
        'lesson_plan.dashboard.view',
        'lesson_plan.plan.manage',
        'lesson_plan.review',
        'lesson_plan.approve',
        'lesson_plan.coverage.manage',
        'lesson_plan.report.view',
        'lesson_plan.settings.manage',
    ];

    /** Teachers author/cover/report on their own rows; HOD review + approval + settings stay with admins. */
    private array $teacherPermissions = [
        'lesson_plan.dashboard.view',
        'lesson_plan.plan.manage',
        'lesson_plan.coverage.manage',
        'lesson_plan.report.view',
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach ($this->permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->permissions);
        }
        if ($teacher = Role::where('name', 'teacher')->first()) {
            $teacher->givePermissionTo($this->teacherPermissions);
        }
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Add `lesson_plan` to every plan's feature list so the module surfaces
        // once the Phase 1 menu is seeded.
        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (!in_array('lesson_plan', $features, true)) {
                $features[] = 'lesson_plan';
                $plan->features = $features;
                $plan->save();
            }
        }
    }

    public function down(): void
    {
        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (in_array('lesson_plan', $features, true)) {
                $plan->features = array_values(array_diff($features, ['lesson_plan']));
                $plan->save();
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->permissions)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

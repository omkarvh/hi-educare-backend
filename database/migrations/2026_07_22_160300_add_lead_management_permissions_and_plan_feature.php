<?php

declare(strict_types=1);

use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Lead Management (Phase 0) — permissions, roles, and plan feature.
 *
 * Menu wiring is intentionally deferred to Phase 1 (no lead.* routes exist yet;
 * the shipped convention is to only add menu rows once their routes are live).
 *
 * `lead.convert` is isolated on purpose — it creates a real Student + parent
 * login + enrolment, so it must never share a gate with "edit an enquiry".
 * Mirrors the assessment/OSM wiring migrations.
 */
return new class extends Migration
{
    private array $permissions = [
        'lead.pipeline.view',    // board, timeline, analytics
        'lead.enquiry.manage',   // leads + activities + documents
        'lead.convert',          // convert lead -> Student  [ADMIN / REGISTRAR ONLY]
        'lead.settings.manage',  // sources, stages, doc checklist, fee, rules  [admin only]
        'lead.report.view',      // funnel / source / conversion + export
        'lead.ai.use',           // gated, billable AI (deferred)
    ];

    /** Front-line counsellors: work the funnel, no convert, no settings. */
    private array $counsellorPermissions = [
        'lead.pipeline.view',
        'lead.enquiry.manage',
        'lead.report.view',
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Permissions.
        foreach ($this->permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        // 2. Role grants.
        if ($admin = Role::where('name', 'school_admin')->first()) {
            $admin->givePermissionTo($this->permissions);
        }

        // Dedicated admission-counsellor role (created if missing).
        $counsellor = Role::firstOrCreate(['name' => 'lead_counsellor']);
        $counsellor->givePermissionTo($this->counsellorPermissions);

        // Receptionists already manage enquiries — extend them into the funnel.
        if ($receptionist = Role::where('name', 'receptionist')->first()) {
            $receptionist->givePermissionTo($this->counsellorPermissions);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 3. Add `lead_management` to every plan's feature list so the module surfaces.
        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (!in_array('lead_management', $features, true)) {
                $features[] = 'lead_management';
                $plan->features = $features;
                $plan->save();
            }
        }
    }

    public function down(): void
    {
        foreach (Plan::all() as $plan) {
            $features = is_array($plan->features) ? $plan->features : [];
            if (in_array('lead_management', $features, true)) {
                $plan->features = array_values(array_diff($features, ['lead_management']));
                $plan->save();
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', $this->permissions)->delete();

        if ($counsellor = Role::where('name', 'lead_counsellor')->first()) {
            $counsellor->delete();
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};

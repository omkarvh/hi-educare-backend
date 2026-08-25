<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

/**
 * Phase 3 storage:
 *
 *   compliance_field_values — EAV for pack fields whose storage = custom
 *     (cwsn_type, minority_group, tet_status, nemis_upi, …). Kept SEPARATE from
 *     the existing custom_fields/custom_field_values (admin-created) so pack
 *     fields keep a STABLE key the validator and government reports can find.
 *
 *   staff_service_events — the staff service book (join / confirmation /
 *     promotion / transfer / increment / training / exit), which the HR module
 *     only ever stored as a single current snapshot.
 *
 * Also adds "Data Records" under the Compliance group (per-record field capture).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_field_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('applies_to', 16);   // student | staff
            $table->unsignedBigInteger('record_id');
            $table->string('field_key', 100);
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['school_id', 'applies_to', 'record_id', 'field_key'], 'cfv_unique');
            $table->index(['school_id', 'applies_to', 'field_key']); // completeness / export
            $table->index(['applies_to', 'record_id']);
        });

        Schema::create('staff_service_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained()->cascadeOnDelete();
            $table->string('event_type', 32); // join|confirmation|promotion|transfer|increment|training|exit|other
            $table->date('effective_date')->nullable();
            $table->string('title');
            $table->text('details')->nullable();
            $table->json('meta')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'staff_id', 'effective_date']);
        });

        $this->addMenuItem();
    }

    public function down(): void
    {
        if ($item = MasterMenuItem::where('route', 'school.compliance.records.index')->first()) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }
        Schema::dropIfExists('staff_service_events');
        Schema::dropIfExists('compliance_field_values');
    }

    private function addMenuItem(): void
    {
        $group = MasterMenuItem::where('name', 'Compliance & Governance')->whereNull('route')->first();
        if (!$group) {
            return;
        }

        $item = MasterMenuItem::firstOrCreate(
            ['route' => 'school.compliance.records.index'],
            ['name' => 'Data Records', 'module_key' => 'compliance', 'icon' => 'fas fa-fw fa-user-check', 'is_header' => false]
        );

        foreach (Role::where('name', 'school_admin')->get() as $role) {
            $groupRow = RoleMenuStructure::where('role_id', $role->id)
                ->where('master_menu_item_id', $group->id)->first();
            if (!$groupRow) {
                continue;
            }
            $order = (int) RoleMenuStructure::where('role_id', $role->id)
                ->where('parent_id', $groupRow->id)->max('order') + 1;

            RoleMenuStructure::firstOrCreate(
                ['role_id' => $role->id, 'master_menu_item_id' => $item->id, 'parent_id' => $groupRow->id],
                ['order' => $order]
            );
        }
    }
};

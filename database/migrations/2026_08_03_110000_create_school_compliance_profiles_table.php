<?php

declare(strict_types=1);

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

/**
 * Phase 1 — School Compliance Profile: the institutional UDISE+/SARAS/OASIS/SQAAF
 * record the ERP has never had (the schools table only carries school_code and
 * affiliated_by). One row per school. Structured scalar columns for identity and
 * affiliation (also the storage-binding target for the pack's school-level fields
 * udise_code / affiliation_no); JSON blobs for infrastructure, SQAAF and any
 * pack custom school fields (extra).
 *
 * Also adds the "School Profile" menu item under the Compliance & Governance
 * group created in Phase 0.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_compliance_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->unique()->constrained()->cascadeOnDelete();

            // Identity & recognition
            $table->string('udise_code', 20)->nullable();
            $table->string('recognition_no')->nullable();
            $table->date('recognition_date')->nullable();
            $table->string('management_type', 40)->nullable();
            $table->string('school_category', 40)->nullable();
            $table->string('board', 20)->nullable();
            $table->json('mediums')->nullable();
            $table->string('minority_group', 40)->nullable();
            $table->unsignedSmallInteger('established_year')->nullable();

            // Society / trust
            $table->string('society_name')->nullable();
            $table->string('society_reg_no')->nullable();
            $table->string('trust_name')->nullable();

            // Affiliation (CBSE / board)
            $table->string('affiliation_no')->nullable();
            $table->date('affiliation_valid_from')->nullable();
            $table->date('affiliation_valid_to')->nullable();
            $table->string('affiliation_category', 20)->nullable();

            // Structured blobs
            $table->json('infra')->nullable();  // config('compliance.infrastructure') shape
            $table->json('sqaaf')->nullable();  // domain => score
            $table->json('extra')->nullable();  // pack custom school fields overflow

            $table->timestamps();

            $table->index('udise_code');
        });

        $this->addMenuItem();
    }

    public function down(): void
    {
        $item = MasterMenuItem::where('route', 'school.compliance.profile.edit')->first();
        if ($item) {
            RoleMenuStructure::where('master_menu_item_id', $item->id)->delete();
            $item->delete();
        }

        Schema::dropIfExists('school_compliance_profiles');
    }

    /** Add "School Profile" as the first child under the Compliance group. */
    private function addMenuItem(): void
    {
        $group = MasterMenuItem::where('name', 'Compliance & Governance')->whereNull('route')->first();
        if (!$group) {
            return; // Phase 0 menu migration must run first; skip quietly otherwise.
        }

        $item = MasterMenuItem::firstOrCreate(
            ['route' => 'school.compliance.profile.edit'],
            ['name' => 'School Profile', 'module_key' => 'compliance', 'icon' => 'fas fa-fw fa-school', 'is_header' => false]
        );

        foreach (Role::where('name', 'school_admin')->get() as $role) {
            $groupRow = RoleMenuStructure::where('role_id', $role->id)
                ->where('master_menu_item_id', $group->id)->first();
            if (!$groupRow) {
                continue;
            }

            // Insert right after "Compliance Overview" (order 1) → push others down.
            $overviewId = MasterMenuItem::where('route', 'school.compliance.dashboard')->value('id');
            $afterOrder = (int) RoleMenuStructure::where('role_id', $role->id)
                ->where('parent_id', $groupRow->id)
                ->where('master_menu_item_id', $overviewId)->value('order');
            $insertOrder = $afterOrder + 1;

            RoleMenuStructure::where('role_id', $role->id)
                ->where('parent_id', $groupRow->id)
                ->where('order', '>=', $insertOrder)
                ->increment('order');

            RoleMenuStructure::firstOrCreate(
                ['role_id' => $role->id, 'master_menu_item_id' => $item->id, 'parent_id' => $groupRow->id],
                ['order' => $insertOrder]
            );
        }
    }
};

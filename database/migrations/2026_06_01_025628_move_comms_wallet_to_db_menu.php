<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Create COMMUNICATION Header
        $headerItem = MasterMenuItem::firstOrCreate([
            'name' => 'COMMUNICATION',
            'is_header' => true,
        ]);

        // 2. Create Comms Wallet Item
        $walletItem = MasterMenuItem::firstOrCreate([
            'name' => 'Comms Wallet',
            'route' => 'school.comms.index',
            'icon' => 'fas fa-fw fa-wallet',
            'is_header' => false,
        ]);

        // 3. Attach to school_admin role
        $adminRole = Role::where('name', 'school_admin')->first();

        if ($adminRole) {
            // Find max order for root items to append at the bottom
            $maxOrder = RoleMenuStructure::where('role_id', $adminRole->id)
                ->whereNull('parent_id')
                ->max('order') ?? 100;

            // Attach Header
            $headerStructure = RoleMenuStructure::firstOrCreate([
                'role_id' => $adminRole->id,
                'master_menu_item_id' => $headerItem->id,
                'parent_id' => null,
            ], [
                'order' => $maxOrder + 1
            ]);

            // Attach Wallet Item under the Header
            RoleMenuStructure::firstOrCreate([
                'role_id' => $adminRole->id,
                'master_menu_item_id' => $walletItem->id,
                'parent_id' => $headerStructure->id,
            ], [
                'order' => 1
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('db_menu', function (Blueprint $table) {
            //
        });
    }
};

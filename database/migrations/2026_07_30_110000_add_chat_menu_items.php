<?php

use App\Models\MasterMenuItem;
use App\Models\RoleMenuStructure;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Student–Teacher Chat: sidebar entries + the moderation permission.
 *
 * Menu additions ship as migrations (not seeders) so existing installs pick
 * them up on update. Both items nest under the COMMUNICATION header, matching
 * `2026_06_01_025628_move_comms_wallet_to_db_menu`.
 *
 *   Chat Moderation  → school_admin  (oversight, needs chat.moderate)
 *   Messages         → teacher + school_admin (teacher's own conversations)
 *
 * `module_key = chat` hides both automatically when the school's plan or
 * settings exclude the module.
 */
return new class extends Migration
{
    private const ITEMS = [
        'Chat Moderation' => [
            'route' => 'school.chat.index',
            'icon' => 'fas fa-fw fa-comment-dots',
            'roles' => ['school_admin'],
        ],
        'Messages' => [
            'route' => 'school.messages.index',
            'icon' => 'fas fa-fw fa-comments',
            'roles' => ['teacher', 'school_admin'],
        ],
    ];

    public function up(): void
    {
        // 1. Moderation permission (idempotent — the seeder may have run first).
        Permission::firstOrCreate(['name' => 'chat.moderate']);
        $adminRole = Role::where('name', 'school_admin')->first();
        if ($adminRole && !$adminRole->hasPermissionTo('chat.moderate')) {
            $adminRole->givePermissionTo('chat.moderate');
        }

        // 2. The shared COMMUNICATION header.
        $header = MasterMenuItem::firstOrCreate(
            ['name' => 'COMMUNICATION', 'is_header' => true]
        );

        foreach (self::ITEMS as $name => $spec) {
            $item = MasterMenuItem::firstOrCreate(['name' => $name], [
                'route' => $spec['route'],
                'icon' => $spec['icon'],
                'module_key' => 'chat',
                'is_header' => false,
            ]);

            // Keep route/icon/module_key correct even if a partial row existed.
            $item->forceFill([
                'route' => $spec['route'],
                'icon' => $spec['icon'],
                'module_key' => 'chat',
            ])->save();

            foreach ($spec['roles'] as $roleName) {
                $role = Role::where('name', $roleName)->first();
                if (!$role) {
                    continue;
                }

                // Ensure this role has the COMMUNICATION header at root level.
                $headerStructure = RoleMenuStructure::firstOrCreate([
                    'role_id' => $role->id,
                    'master_menu_item_id' => $header->id,
                    'parent_id' => null,
                ], [
                    'order' => (RoleMenuStructure::where('role_id', $role->id)
                        ->whereNull('parent_id')->max('order') ?? 100) + 1,
                ]);

                // An earlier seeder attached these at ROOT level; drop those
                // strays so the item doesn't appear twice.
                RoleMenuStructure::where('role_id', $role->id)
                    ->where('master_menu_item_id', $item->id)
                    ->whereNull('parent_id')
                    ->delete();

                RoleMenuStructure::firstOrCreate([
                    'role_id' => $role->id,
                    'master_menu_item_id' => $item->id,
                    'parent_id' => $headerStructure->id,
                ], [
                    'order' => (RoleMenuStructure::where('role_id', $role->id)
                        ->where('parent_id', $headerStructure->id)->max('order') ?? 0) + 1,
                ]);
            }
        }
    }

    public function down(): void
    {
        $itemIds = MasterMenuItem::whereIn('name', array_keys(self::ITEMS))->pluck('id');

        RoleMenuStructure::whereIn('master_menu_item_id', $itemIds)->delete();
        MasterMenuItem::whereIn('id', $itemIds)->delete();

        // The COMMUNICATION header is shared with Comms Wallet — leave it.
    }
};

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Student–Teacher Chat: the school-admin moderation permission.
 *
 * The sidebar entries deliberately live in a MIGRATION
 * (`2026_07_30_110000_add_chat_menu_items`) rather than here, so existing
 * installs get them on update — seeders don't run during a system update.
 *
 * App-side access is NOT permission-based: it is gated by the school toggles
 * plus the module plan check (see ChatService::configFor()).
 */
class ChatModuleSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::firstOrCreate(['name' => 'chat.moderate']);

        $adminRole = Role::firstOrCreate(['name' => 'school_admin']);
        $adminRole->givePermissionTo(['chat.moderate']);
    }
}

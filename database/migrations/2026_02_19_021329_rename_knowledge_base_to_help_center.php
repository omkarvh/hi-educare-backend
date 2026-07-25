<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Data-only migration: no-op when the table does not exist.
        // master_menu_items is created by the baseline schema in
        // database/migrations/archived/, which Laravel does not auto-discover, so on a
        // freshly migrated database (notably migrate:fresh, which every RefreshDatabase
        // test runs) the table is absent and this would abort the whole migration run.
        if (! Schema::hasTable('master_menu_items')) {
            return;
        }

        // Rename sidebar menu items: "Knowledge Base" → "Help Center"
        DB::table('master_menu_items')
            ->where('name', 'Knowledge Base')
            ->update(['name' => 'Help Center']);

        DB::table('master_menu_items')
            ->where('name', 'KB Categories')
            ->update(['name' => 'Manage Categories']);

        DB::table('master_menu_items')
            ->where('name', 'KB Articles')
            ->update(['name' => 'Browse Articles']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('master_menu_items')) {
            return;
        }

        DB::table('master_menu_items')
            ->where('name', 'Help Center')
            ->update(['name' => 'Knowledge Base']);

        DB::table('master_menu_items')
            ->where('name', 'Manage Categories')
            ->update(['name' => 'KB Categories']);

        DB::table('master_menu_items')
            ->where('name', 'Browse Articles')
            ->update(['name' => 'KB Articles']);
    }
};

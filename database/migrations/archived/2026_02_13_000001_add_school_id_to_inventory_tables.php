<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // --- 1. Add school_id to inventory_item_issues ---
        Schema::table('inventory_item_issues', function (Blueprint $table) {
            $table->foreignId('school_id')->nullable()->after('id')->constrained()->onDelete('cascade');
        });

        // Backfill from the related inventory_items table
        DB::statement('
            UPDATE inventory_item_issues
            SET school_id = (
                SELECT school_id FROM inventory_items
                WHERE inventory_items.id = inventory_item_issues.inventory_item_id
            )
            WHERE school_id IS NULL
        ');

        // Now make it non-nullable
        Schema::table('inventory_item_issues', function (Blueprint $table) {
            $table->foreignId('school_id')->nullable(false)->change();
        });

        // --- 2. Add school_id to inventory_stock_adds ---
        Schema::table('inventory_stock_adds', function (Blueprint $table) {
            $table->foreignId('school_id')->nullable()->after('id')->constrained()->onDelete('cascade');
        });

        // Backfill from the related inventory_items table
        DB::statement('
            UPDATE inventory_stock_adds
            SET school_id = (
                SELECT school_id FROM inventory_items
                WHERE inventory_items.id = inventory_stock_adds.inventory_item_id
            )
            WHERE school_id IS NULL
        ');

        // Now make it non-nullable
        Schema::table('inventory_stock_adds', function (Blueprint $table) {
            $table->foreignId('school_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_item_issues', function (Blueprint $table) {
            $table->dropForeign(['school_id']);
            $table->dropColumn('school_id');
        });

        Schema::table('inventory_stock_adds', function (Blueprint $table) {
            $table->dropForeign(['school_id']);
            $table->dropColumn('school_id');
        });
    }
};

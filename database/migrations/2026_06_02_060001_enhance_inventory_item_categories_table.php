<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_item_categories', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory_item_categories', 'type')) {
                $table->enum('type', ['consumable', 'saleable'])->default('consumable')->after('name');
            }
            if (!Schema::hasColumn('inventory_item_categories', 'description')) {
                $table->string('description')->nullable()->after('type');
            }
            if (!Schema::hasColumn('inventory_item_categories', 'icon')) {
                $table->string('icon')->nullable()->after('description'); // FontAwesome class
            }
        });
    }

    public function down(): void
    {
        Schema::table('inventory_item_categories', function (Blueprint $table) {
            $table->dropColumn(['type', 'description', 'icon']);
        });
    }
};

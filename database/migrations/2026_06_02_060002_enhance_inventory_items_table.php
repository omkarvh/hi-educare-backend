<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory_items', 'sku')) {
                $table->string('sku')->nullable()->after('name'); // Auto-generated or manual
            }
            if (!Schema::hasColumn('inventory_items', 'item_type')) {
                $table->enum('item_type', ['consumable', 'saleable'])->default('consumable')->after('sku');
            }
            if (!Schema::hasColumn('inventory_items', 'unit')) {
                $table->string('unit', 50)->default('pcs')->after('item_type'); // pcs, kg, litre, box, ream, etc.
            }
            if (!Schema::hasColumn('inventory_items', 'unit_price')) {
                $table->decimal('unit_price', 10, 2)->nullable()->after('unit'); // Purchase price per unit
            }
            if (!Schema::hasColumn('inventory_items', 'selling_price')) {
                $table->decimal('selling_price', 10, 2)->nullable()->after('unit_price'); // For saleable items
            }
            if (!Schema::hasColumn('inventory_items', 'minimum_stock_level')) {
                $table->integer('minimum_stock_level')->default(0)->after('stock_quantity'); // Low stock alert threshold
            }
            if (!Schema::hasColumn('inventory_items', 'expiry_date')) {
                $table->date('expiry_date')->nullable()->after('minimum_stock_level'); // For medicines, lab consumables
            }
            if (!Schema::hasColumn('inventory_items', 'location')) {
                $table->string('location', 255)->nullable()->after('expiry_date'); // Storage location (Room/Shelf)
            }
            if (!Schema::hasColumn('inventory_items', 'barcode')) {
                $table->string('barcode')->nullable()->after('location'); // Barcode number
            }
            if (!Schema::hasColumn('inventory_items', 'image')) {
                $table->string('image')->nullable()->after('barcode'); // Item photo (e.g. uniforms)
            }
            if (!Schema::hasColumn('inventory_items', 'description')) {
                $table->text('description')->nullable()->after('image');
            }
            if (!Schema::hasColumn('inventory_items', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('description');
            }
        });

        // Tenant-safe unique SKU (unique per school; multiple NULLs allowed in MySQL).
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->unique(['school_id', 'sku'], 'inventory_items_school_sku_unique');
            $table->index('barcode', 'inventory_items_barcode_index');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropUnique('inventory_items_school_sku_unique');
            $table->dropIndex('inventory_items_barcode_index');
            $table->dropColumn([
                'sku', 'item_type', 'unit', 'unit_price', 'selling_price',
                'minimum_stock_level', 'expiry_date', 'location', 'barcode',
                'image', 'description', 'is_active',
            ]);
        });
    }
};

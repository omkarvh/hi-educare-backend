<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_suppliers', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory_suppliers', 'contact_person')) {
                $table->string('contact_person')->nullable()->after('name');
            }
            if (!Schema::hasColumn('inventory_suppliers', 'gstin')) {
                $table->string('gstin', 20)->nullable()->after('address'); // For Indian GST
            }
            if (!Schema::hasColumn('inventory_suppliers', 'pan')) {
                $table->string('pan', 15)->nullable()->after('gstin');
            }
            if (!Schema::hasColumn('inventory_suppliers', 'supplier_type')) {
                $table->enum('supplier_type', ['general', 'book_vendor', 'uniform_vendor', 'medical', 'other'])
                    ->default('general')->after('pan');
            }
            if (!Schema::hasColumn('inventory_suppliers', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('supplier_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('inventory_suppliers', function (Blueprint $table) {
            $table->dropColumn(['contact_person', 'gstin', 'pan', 'supplier_type', 'is_active']);
        });
    }
};

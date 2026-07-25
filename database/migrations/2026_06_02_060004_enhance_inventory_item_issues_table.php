<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Convert staff-only issuance into a polymorphic-style issuance that
     * supports staff, students, and departments.
     */
    public function up(): void
    {
        // 1. Add the new columns (issued_to_id stays nullable during backfill).
        Schema::table('inventory_item_issues', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory_item_issues', 'issued_to_type')) {
                $table->string('issued_to_type')->default('staff')->after('inventory_item_id'); // staff, student, department
            }
            if (!Schema::hasColumn('inventory_item_issues', 'issued_to_id')) {
                $table->unsignedBigInteger('issued_to_id')->nullable()->after('issued_to_type');
            }
            if (!Schema::hasColumn('inventory_item_issues', 'issued_by')) {
                $table->foreignId('issued_by')->nullable()->after('issued_to_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('inventory_item_issues', 'remarks')) {
                $table->text('remarks')->nullable()->after('status');
            }
        });

        // 2. Backfill from the legacy staff_id column.
        if (Schema::hasColumn('inventory_item_issues', 'staff_id')) {
            DB::statement("
                UPDATE inventory_item_issues
                SET issued_to_type = 'staff', issued_to_id = staff_id
                WHERE issued_to_id IS NULL AND staff_id IS NOT NULL
            ");

            // 3. Drop the legacy FK + column.
            Schema::table('inventory_item_issues', function (Blueprint $table) {
                $table->dropForeign(['staff_id']);
                $table->dropColumn('staff_id');
            });
        }

        // 4. Now make issued_to_id required and index the morph pair.
        Schema::table('inventory_item_issues', function (Blueprint $table) {
            $table->unsignedBigInteger('issued_to_id')->nullable(false)->change();
            $table->index(['issued_to_type', 'issued_to_id'], 'inventory_issues_issued_to_index');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_item_issues', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory_item_issues', 'staff_id')) {
                $table->foreignId('staff_id')->nullable()->after('inventory_item_id')->constrained()->onDelete('cascade');
            }
        });

        // Restore staff_id from issued_to_id where the issuance was to staff.
        DB::statement("
            UPDATE inventory_item_issues
            SET staff_id = issued_to_id
            WHERE issued_to_type = 'staff'
        ");

        Schema::table('inventory_item_issues', function (Blueprint $table) {
            $table->dropIndex('inventory_issues_issued_to_index');
            if (Schema::hasColumn('inventory_item_issues', 'issued_by')) {
                $table->dropForeign(['issued_by']);
            }
            $table->dropColumn(['issued_to_type', 'issued_to_id', 'issued_by', 'remarks']);
        });
    }
};

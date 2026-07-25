<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gives each school explicit control over the order of its classes.
 *
 * SchoolClass::scopeOrderedByLevel() ranks classes with a hardcoded CASE that
 * only understands Indian naming (Nursery / LKG / UKG / PP1-2 / Roman I-XII).
 * Every other vocabulary falls through to the ELSE branch and collapses to a
 * single rank, which degrades to alphabetical — so a school using "Year 7",
 * "Year 10", "Year 11" gets them listed as Year 10, Year 11, Year 7.
 *
 * NULL IS THE POINT, NOT AN OVERSIGHT. The column is deliberately left NULL for
 * every existing row and is NOT backfilled:
 *
 *   sort_order NULL  -> ORDER BY COALESCE(NULL, <CASE>) == ORDER BY <CASE>
 *
 * which is the pre-existing expression, unchanged. So every school that never
 * touches the new drag-order UI keeps byte-identical ordering, and this
 * migration is a pure additive no-op for them. A school only leaves the
 * heuristic when it explicitly reorders, at which point the reorder endpoint
 * writes sort_order for ALL of that school's classes in one transaction — the
 * mixed NULL/non-NULL state is unreachable by construction (see
 * SchoolClassController::reorder() and ::store()).
 *
 * NO INDEX, ON PURPOSE. The ordering is an expression (COALESCE over a CASE),
 * so MySQL can never satisfy it from an index — it filesorts regardless. The
 * table is also tiny by nature (one row per class per school; the largest
 * school in this database has 14). An index on (school_id, sort_order) would be
 * unusable for the sort, would not be selective enough to help the WHERE, and
 * would only add write overhead. Measured, not assumed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('school_classes')) {
            return; // older/partial schema — nothing to extend
        }

        if (Schema::hasColumn('school_classes', 'sort_order')) {
            return; // already applied
        }

        Schema::table('school_classes', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')
                ->nullable()
                ->after('name')
                ->comment('Explicit per-school class order. NULL = fall back to the name heuristic in scopeOrderedByLevel().');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('school_classes') || !Schema::hasColumn('school_classes', 'sort_order')) {
            return;
        }

        Schema::table('school_classes', function (Blueprint $table) {
            $table->dropColumn('sort_order');
        });
    }
};

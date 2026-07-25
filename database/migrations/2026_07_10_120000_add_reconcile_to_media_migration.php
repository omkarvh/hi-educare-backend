<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extends the migration ledger to also drive Compare & Restore (reconcile):
 * a run can be a straight migrate or a bidirectional reconcile, and each item
 * carries the direction it should move (copy up to cloud, restore down to
 * local, or a size conflict awaiting an operator decision).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_migration_runs', function (Blueprint $table) {
            // migrate | reconcile
            $table->string('mode')->default('migrate')->after('dest_disk')->index();
        });

        Schema::table('media_migration_items', function (Blueprint $table) {
            // null (plain migrate) | copy_up | restore_down | conflict
            $table->string('action')->nullable()->after('path');
            // size on the other side, for conflict display
            $table->unsignedBigInteger('dest_size')->nullable()->after('size');
        });
    }

    public function down(): void
    {
        Schema::table('media_migration_runs', function (Blueprint $table) {
            $table->dropColumn('mode');
        });
        Schema::table('media_migration_items', function (Blueprint $table) {
            $table->dropColumn(['action', 'dest_size']);
        });
    }
};

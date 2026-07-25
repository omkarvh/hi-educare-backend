<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A single migration run now carries BOTH public and private media so the
 * operator moves everything to the cloud in one pass. Each ledger item is
 * tagged with its scope so step() knows which disk pair to copy it between:
 *   - public  : source_disk (public)  → dest_disk (public_cloud)  [bucket root]
 *   - private : local (storage/app/private) → cloud_private        [bucket private/]
 * and cutover() flips the matching disk flag for each scope present.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('media_migration_items') && !Schema::hasColumn('media_migration_items', 'scope')) {
            Schema::table('media_migration_items', function (Blueprint $table) {
                $table->string('scope', 16)->default('public')->after('run_id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('media_migration_items') && Schema::hasColumn('media_migration_items', 'scope')) {
            Schema::table('media_migration_items', function (Blueprint $table) {
                $table->dropColumn('scope');
            });
        }
    }
};

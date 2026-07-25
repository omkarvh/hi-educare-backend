<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A Jitsi class derives its meeting_link (its own moderated room page) only
 * after the row is inserted and has an id, so meeting_link must be nullable.
 * It was NOT NULL with no default, making the "insert then link" flow depend on
 * the schedule form always sending a value. Relax it (raw SQL to avoid the
 * doctrine/dbal requirement of ->change()).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('live_classes', 'meeting_link')) {
            DB::statement('ALTER TABLE `live_classes` MODIFY `meeting_link` TEXT NULL');
        }
    }

    public function down(): void
    {
        // Backfill any nulls before restoring NOT NULL so the change is reversible.
        DB::statement("UPDATE `live_classes` SET `meeting_link` = '' WHERE `meeting_link` IS NULL");
        DB::statement('ALTER TABLE `live_classes` MODIFY `meeting_link` TEXT NOT NULL');
    }
};

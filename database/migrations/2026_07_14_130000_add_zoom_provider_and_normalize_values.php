<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Add the Zoom provider to the catalog and normalise the legacy live_classes
 * provider value 'external' -> 'external_link' so the column matches the
 * canonical provider keys used by the catalog-driven schedule form.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('meeting_providers')->updateOrInsert(
            ['key' => 'zoom'],
            ['name' => 'Zoom', 'is_active' => true, 'updated_at' => now(), 'created_at' => now()]
        );

        DB::table('live_classes')->where('provider', 'external')->update(['provider' => 'external_link']);
    }

    public function down(): void
    {
        DB::table('live_classes')->where('provider', 'external_link')->update(['provider' => 'external']);
        DB::table('meeting_providers')->where('key', 'zoom')->delete();
    }
};

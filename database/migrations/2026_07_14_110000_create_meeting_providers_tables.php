<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Live Class provider plugin layer (mirrors the payment-gateway pattern).
 *
 *  - meeting_providers        : the seeded catalog of available providers.
 *  - school_meeting_provider  : per-school configuration (encrypted creds,
 *                               settings, active/default flags).
 *  - live_classes.*           : provider-agnostic columns so API providers
 *                               (Zoom/Meet/BBB) need no further migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('meeting_providers')) {
            Schema::create('meeting_providers', function (Blueprint $table): void {
                $table->id();
                $table->string('key')->unique();      // 'jitsi', 'external_link', 'zoom', ...
                $table->string('name');
                $table->boolean('is_active')->default(true); // superadmin can retire a provider globally
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('school_meeting_provider')) {
            Schema::create('school_meeting_provider', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('school_id')->constrained()->onDelete('cascade');
                $table->foreignId('meeting_provider_id')->constrained('meeting_providers')->onDelete('cascade');
                $table->text('credentials')->nullable();   // JSON, encrypted at the model layer
                $table->json('settings')->nullable();       // non-secret prefs (waiting room, toolbar, ...)
                $table->boolean('is_active')->default(false);
                $table->boolean('is_default')->default(false);
                $table->timestamps();

                $table->unique(['school_id', 'meeting_provider_id']);
            });
        }

        Schema::table('live_classes', function (Blueprint $table): void {
            if (! Schema::hasColumn('live_classes', 'provider_meeting_id')) {
                $table->string('provider_meeting_id')->nullable()->after('room_name'); // Zoom id / Meet space / BBB meetingID
            }
            if (! Schema::hasColumn('live_classes', 'host_url')) {
                $table->text('host_url')->nullable()->after('provider_meeting_id');     // start_url for the host
            }
            if (! Schema::hasColumn('live_classes', 'join_url')) {
                $table->text('join_url')->nullable()->after('host_url');                // attendee URL
            }
            if (! Schema::hasColumn('live_classes', 'provider_meta')) {
                $table->json('provider_meta')->nullable()->after('join_url');           // passcodes / raw payload
            }
            if (! Schema::hasColumn('live_classes', 'timezone')) {
                $table->string('timezone')->nullable()->after('provider_meta');         // school TZ snapshot
            }
        });

        // Seed the catalog (idempotent).
        foreach ([
            ['key' => 'jitsi',         'name' => 'Jitsi Meet'],
            ['key' => 'external_link', 'name' => 'External Link (Zoom / Meet / Teams)'],
        ] as $row) {
            DB::table('meeting_providers')->updateOrInsert(
                ['key' => $row['key']],
                ['name' => $row['name'], 'is_active' => true, 'updated_at' => now(), 'created_at' => now()]
            );
        }
    }

    public function down(): void
    {
        Schema::table('live_classes', function (Blueprint $table): void {
            foreach (['provider_meeting_id', 'host_url', 'join_url', 'provider_meta', 'timezone'] as $col) {
                if (Schema::hasColumn('live_classes', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('school_meeting_provider');
        Schema::dropIfExists('meeting_providers');
    }
};

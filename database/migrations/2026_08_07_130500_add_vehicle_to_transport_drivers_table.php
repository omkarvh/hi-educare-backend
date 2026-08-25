<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The bus this driver normally drives.
 *
 * Needed in P1, not P2: the tracking endpoints resolve a VEHICLE (that is what
 * a GPS ping belongs to), and a driver who signs in with a Driver ID has no
 * vehicle otherwise — their pings would have nowhere to go and tracking would
 * silently stop working the day a school switched to the new sign-in.
 *
 * Nullable because a relief driver may be assigned per trip once vehicle_trips
 * lands (P2); from then on the trip's vehicle wins and this is only the default.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transport_drivers', function (Blueprint $table) {
            $table->foreignId('vehicle_id')->nullable()->after('campus_worker_id')
                ->constrained('vehicles')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transport_drivers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vehicle_id');
        });
    }
};

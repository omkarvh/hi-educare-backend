<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bind breadcrumbs and stop arrivals to the trip they belong to.
 *
 * Nullable throughout: every row already in these tables predates trips, and
 * back-filling would be guesswork. Historic rows simply have no trip and are
 * excluded from per-trip replay — which is honest, rather than inventing a
 * trip boundary that was never recorded.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicle_trackings', function (Blueprint $table) {
            $table->foreignId('vehicle_trip_id')->nullable()->after('vehicle_id')
                ->constrained()->nullOnDelete();
            $table->index(['vehicle_trip_id', 'recorded_at']);
        });

        Schema::table('stop_arrivals', function (Blueprint $table) {
            $table->foreignId('vehicle_trip_id')->nullable()->after('vehicle_id')
                ->constrained()->nullOnDelete();

            // auto_geofence (the 200m detection in ProcessGpsPing) vs
            // driver_manual (the driver said so). Reports must be able to tell
            // a detected arrival from a claimed one.
            $table->string('source', 20)->default('auto_geofence')->after('trip_date');

            $table->decimal('arrival_lat', 10, 7)->nullable();
            $table->decimal('arrival_lng', 10, 7)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_trackings', function (Blueprint $table) {
            $table->dropIndex(['vehicle_trip_id', 'recorded_at']);
            $table->dropConstrainedForeignId('vehicle_trip_id');
        });

        Schema::table('stop_arrivals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vehicle_trip_id');
            $table->dropColumn(['source', 'arrival_lat', 'arrival_lng']);
        });
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A single run of a bus. THE unit of record for the whole module.
 *
 * Before this, a "trip" was the boolean vehicles.is_trip_active — turn the app
 * off and it evaporated. There was no start time, no end time, no distance, no
 * record of who drove, and no history at all.
 *
 * Everything else now hangs off a trip: GPS breadcrumbs, stop arrivals, and
 * (from P3) student boarding. That is what makes replay, distance, punctuality
 * and per-driver accountability possible.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_trips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transport_route_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('transport_route_schedule_id')->nullable()->constrained()->nullOnDelete();

            // Who ACTUALLY drove, which is not always the route's default driver
            // — a relief driver signs in with their own ID and the record stays
            // correct. Nullable: a hardware-tracker-only bus has no driver.
            $table->foreignId('transport_driver_id')->nullable()->constrained()->nullOnDelete();

            $table->date('trip_date');
            $table->string('direction', 10)->default('pickup');

            // scheduled | in_progress | completed | cancelled | abandoned
            $table->string('status', 20)->default('in_progress');

            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();

            $table->unsignedInteger('start_odometer')->nullable();
            $table->unsignedInteger('end_odometer')->nullable();
            $table->decimal('distance_km', 8, 2)->nullable();

            $table->decimal('start_lat', 10, 7)->nullable();
            $table->decimal('start_lng', 10, 7)->nullable();
            $table->decimal('end_lat', 10, 7)->nullable();
            $table->decimal('end_lng', 10, 7)->nullable();

            $table->decimal('max_speed', 6, 2)->nullable();
            $table->decimal('avg_speed', 6, 2)->nullable();

            $table->time('planned_start_time')->nullable();
            $table->integer('delay_minutes')->nullable();

            // Denormalised counters so the live console does not aggregate
            // trip_student_events on every poll. Populated from P3.
            $table->unsignedSmallInteger('student_total')->default(0);
            $table->unsignedSmallInteger('student_picked')->default(0);
            $table->unsignedSmallInteger('student_absent')->default(0);

            // driver | auto_geofence | admin — how the trip began, so an
            // auto-started trip is distinguishable in reports.
            $table->string('started_by', 20)->default('driver');
            $table->string('closed_by', 20)->nullable(); // driver|auto|admin

            $table->string('cancelled_reason', 190)->nullable();
            $table->text('note')->nullable();

            $table->timestamps();

            $table->index(['school_id', 'trip_date']);
            $table->index(['vehicle_id', 'status']);
            $table->index(['transport_driver_id', 'trip_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_trips');
    }
};

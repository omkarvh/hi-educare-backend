<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When a route actually runs.
 *
 * Until now there was no notion of a morning pickup versus an afternoon drop:
 * route_stops carried pickup_time / drop_time columns that nothing consumed as
 * a schedule, and code assumed one route per vehicle. This is what turns a route
 * into a timetable — and it is the anchor every §7 alarm and escalation measures
 * lateness against.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_route_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transport_route_id')->constrained()->cascadeOnDelete();

            $table->string('direction', 10)->default('pickup'); // pickup|drop
            $table->string('label', 60)->nullable();            // "Morning Pickup"

            $table->time('start_time');
            $table->time('end_time')->nullable();

            // ["mon","tue",...] — empty/null means every working day.
            $table->json('days_of_week')->nullable();

            // Optional overrides. Null = use the route's vehicle / no default driver.
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->foreignId('transport_driver_id')->nullable()->constrained('transport_drivers')->nullOnDelete();

            // §7: lets a school tune (or silence) adherence alerts per route
            // without having to deactivate the route itself.
            $table->unsignedSmallInteger('grace_minutes')->default(3);
            $table->boolean('alerts_enabled')->default(true);

            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'is_active']);
            $table->index(['transport_route_id', 'direction']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_route_schedules');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The audit trail behind "the bus never left".
 *
 * Records every reminder sent, alarm fired, snooze, decline, late start, miss
 * and escalation. Two jobs:
 *
 *  1. Dedupe — the scan runs every minute, so a stage must fire exactly once
 *     per schedule per day. That is what the unique index enforces.
 *  2. Evidence — "we alerted the driver four times and escalated twice; nobody
 *     started the bus" is the sentence that protects a school in a parent
 *     dispute, and it needs rows to stand on.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_adherence_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transport_route_schedule_id')->nullable()
                ->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_trip_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('transport_driver_id')->nullable()
                ->constrained('transport_drivers')->nullOnDelete();

            $table->date('trip_date');

            // reminder | not_started | escalated | missed | declined
            // | late_start | alarm_fired | snoozed | auto_started | silent_gap
            // | permission_lost
            $table->string('type', 30);

            // Ladder rung: t-30, t-10, overdue, manager, admin, missed.
            // NULL for events reported by the app rather than produced by the
            // scan — MySQL allows many NULLs in a unique index, so those never
            // collide with each other.
            $table->string('stage', 20)->nullable();

            $table->integer('offset_minutes')->nullable();
            $table->string('channel', 20)->nullable();   // push|db|sms
            $table->string('recipient_type', 20)->nullable(); // driver|staff
            $table->unsignedBigInteger('recipient_id')->nullable();

            $table->json('meta')->nullable();

            $table->timestamps();

            // One rung per schedule per day. This is what stops a per-minute
            // scan from sending the same "bus not started" push sixty times.
            $table->unique(
                ['school_id', 'transport_route_schedule_id', 'trip_date', 'stage'],
                'tae_schedule_day_stage_unique'
            );
            $table->index(['school_id', 'trip_date', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_adherence_events');
    }
};

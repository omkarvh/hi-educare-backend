<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Something went wrong on the road (plan §4.6).
 *
 * Two very different things share this table on purpose:
 *
 *  - **SOS** — one button, fans out to the school immediately. This is the row
 *    that makes a principal call the product serious, and the reason the whole
 *    write path has to work in one tap with no reason picker in the way.
 *  - **Everything else** — breakdown, accident, traffic, detour. Logged calmly,
 *    read later, and the raw material for "which route is always late".
 *
 * `vehicle_trip_id` is NULLABLE and that is the important part. A bus that will
 * not start at 06:40 has no trip open, and that is the single most urgent thing
 * a driver can report. Tying an incident to a trip would have made the one case
 * that matters most impossible to record.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            // Null when nothing was running — see the class note above.
            $table->foreignId('vehicle_trip_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('transport_driver_id')->nullable()
                ->constrained('transport_drivers')->nullOnDelete();

            // sos | breakdown | accident | traffic_jam | detour | late_start | other
            $table->string('type', 20);

            // low | medium | high | critical
            $table->string('severity', 10)->default('medium');

            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->text('note')->nullable();
            $table->string('photo_path')->nullable();

            $table->timestamp('reported_at');
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();

            // The offline idempotency key, same contract as trip_student_events:
            // a driver pressing SOS in a dead zone must be able to have the row
            // replayed blindly when signal returns without raising a second
            // alarm at the school.
            $table->uuid('client_event_id')->nullable();

            $table->timestamps();

            $table->unique(['school_id', 'client_event_id'], 'trip_incidents_client_event_unique');
            $table->index(['school_id', 'reported_at']);
            // Powers the Live Ops banner: open incidents, newest first.
            $table->index(['school_id', 'resolved_at', 'severity'], 'trip_incidents_open_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_incidents');
    }
};

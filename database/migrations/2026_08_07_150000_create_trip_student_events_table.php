<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who actually got on and off the bus.
 *
 * Nothing in the codebase recorded this before: student_transports stores the
 * ASSIGNMENT (student → route → stop) and nothing else, so "was my child picked
 * up?" was unanswerable.
 *
 * One row per student per trip. A pickup run and a drop run are separate trips,
 * so a full day is naturally two rows rather than awkward AM/PM columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trip_student_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_trip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('route_stop_id')->nullable()->constrained()->nullOnDelete();

            // pending|picked|absent|dropped|no_show|dropped_elsewhere
            $table->string('status', 20)->default('pending');

            $table->timestamp('event_at')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();

            // manual|qr|rfid|face|auto — how the driver recorded it, so a tap
            // and a scan are distinguishable in an audit.
            $table->string('method', 20)->default('manual');

            $table->foreignId('recorded_by_driver_id')->nullable()
                ->constrained('transport_drivers')->nullOnDelete();

            // THE offline idempotency key. The app writes every action to a
            // local outbox with a client-generated UUID and flushes it blindly
            // when signal returns; this unique index is what makes replaying
            // that queue safe instead of duplicating every boarding.
            $table->uuid('client_event_id')->nullable();

            $table->string('note', 255)->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamp('guardian_notified_at')->nullable();

            $table->timestamps();

            // One row per student per trip — marking twice updates, never
            // inserts a second conflicting record.
            $table->unique(['vehicle_trip_id', 'student_id']);
            $table->unique(['school_id', 'client_event_id']);
            $table->index(['school_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_student_events');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per phone a driver has signed in on.
 *
 * This is what makes revocation possible. The old model authenticated with
 * vehicles.api_token — a permanent, non-expiring string that was also the
 * hardware GPS tracker's credential, so there was no way to sign out one phone
 * without breaking the tracker too.
 *
 * health_json additionally carries the liveness/permission state the driver app
 * reports (§7 Layer 5), so an admin can see "battery optimisation is ON, this
 * bus will stop reporting" BEFORE the tracking dies rather than after.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transport_driver_id')->constrained()->cascadeOnDelete();

            $table->string('device_uuid', 120);
            $table->string('platform', 20)->nullable();   // android|ios
            $table->string('model', 120)->nullable();
            $table->string('app_version', 30)->nullable();
            $table->string('fcm_token', 255)->nullable();

            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->json('health_json')->nullable();

            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_reason', 190)->nullable();

            $table->timestamps();

            // A driver may legitimately re-install on the same handset, so the
            // pair is unique rather than the uuid alone (the same phone could be
            // handed to a different driver).
            $table->unique(['transport_driver_id', 'device_uuid']);
            $table->index(['school_id', 'last_seen_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_devices');
    }
};

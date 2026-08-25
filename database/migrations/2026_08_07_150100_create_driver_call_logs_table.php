<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every time a driver is shown a guardian's phone number.
 *
 * The driver app needs a call button to be useful, but handing a bus driver a
 * list of parents' mobile numbers is a real privacy exposure. The compromise is
 * that the number is shown only for students on today's trip, and every reveal
 * is recorded — so a school can answer "who called my wife?" with evidence
 * rather than a shrug.
 *
 * The number is stored MASKED: the log has to prove a call happened without
 * itself becoming a second copy of the parent contact list.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('driver_call_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transport_driver_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vehicle_trip_id')->nullable()->constrained()->nullOnDelete();

            $table->string('phone_masked', 30)->nullable();
            $table->timestamp('called_at');

            $table->timestamps();

            $table->index(['school_id', 'called_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('driver_call_logs');
    }
};

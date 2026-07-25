<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('biometric_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->index();
            $table->unsignedBigInteger('biometric_device_id')->nullable()->index();
            $table->string('user_id')->index(); // The ID from the device (enroll number)
            $table->dateTime('timestamp');
            $table->integer('status')->default(0); // 0: Check-In, 1: Check-Out, etc.
            $table->integer('verification_mode')->default(1);
            $table->json('raw_data')->nullable(); // Store full JSON for debugging
            $table->boolean('is_processed')->default(false); // If processed into main attendance table
            $table->timestamps();

            $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
            $table->foreign('biometric_device_id')->references('id')->on('biometric_devices')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('biometric_logs');
    }
};

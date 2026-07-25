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
        Schema::create('biometric_commands', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->index();
            $table->unsignedBigInteger('biometric_device_id')->nullable()->index(); // Null = All Devices
            $table->string('command'); // e.g., clear_logs, reboot, sync_users
            $table->json('payload')->nullable(); // Extra params
            $table->string('status')->default('pending'); // pending, processing, completed, failed
            $table->text('result')->nullable(); // Output from agent
            $table->timestamp('fetched_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();

            $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
            $table->foreign('biometric_device_id')->references('id')->on('biometric_devices')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('biometric_commands');
    }
};

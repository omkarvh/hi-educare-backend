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
        Schema::create('biometric_devices', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->index(); // Link to school
            $table->string('name'); // e.g. "Main Gate"
            $table->string('ip_address'); // e.g. "192.168.1.201"
            $table->integer('port')->default(4370);
            $table->string('serial_number')->nullable();
            $table->enum('direction', ['in', 'out', 'auto'])->default('auto'); // For attendance logic
            $table->string('status')->default('active'); // active, inactive, offline
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            // Foreign key constraint (optional, depending on strictness)
             $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('biometric_devices');
    }
};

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
    Schema::create('vehicles', function (Blueprint $table) {
        $table->id();
        $table->foreignId('school_id')->constrained()->onDelete('cascade');
        $table->string('vehicle_number');
        $table->string('model')->nullable();
        $table->integer('capacity')->nullable();
        $table->string('driver_name')->nullable();
        $table->string('driver_phone')->nullable();
        
        // --- TRACKING FIELDS ---
        $table->string('gps_device_imei')->nullable()->unique(); // The unique ID of the GPS tracker
        $table->boolean('tracking_enabled')->default(false);
        
        $table->text('note')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};

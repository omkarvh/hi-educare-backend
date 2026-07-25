<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stop_arrivals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->onDelete('cascade');
            $table->foreignId('route_stop_id')->constrained()->onDelete('cascade');
            $table->date('trip_date');
            $table->timestamp('arrived_at');
            $table->timestamp('departed_at')->nullable();
            
            // Prevent duplicate arrival records for same stop on same day
            $table->unique(['vehicle_id', 'route_stop_id', 'trip_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stop_arrivals');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Create proximity_alerts table
        Schema::create('proximity_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->onDelete('cascade');
            $table->foreignId('route_stop_id')->constrained()->onDelete('cascade');
            $table->foreignId('student_id')->constrained()->onDelete('cascade');
            $table->date('trip_date');
            $table->decimal('distance_km', 5, 2);
            $table->timestamp('notified_at');
            
            // One alert per student per stop per day
            $table->unique(['student_id', 'route_stop_id', 'trip_date'], 'proximity_alert_unique');
        });

        // 2. Add the "bus_proximity_alert" notification type
        DB::table('notification_types')->insertOrIgnore([
            'name' => 'bus_proximity_alert',
            'description' => 'Alert parents when the school bus is approaching their child\'s stop',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('proximity_alerts');
        DB::table('notification_types')->where('name', 'bus_proximity_alert')->delete();
    }
};

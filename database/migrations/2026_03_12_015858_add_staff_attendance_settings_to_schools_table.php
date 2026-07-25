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
        Schema::table('schools', function (Blueprint $table) {
            $table->boolean('staff_attendance_geolocation_enabled')->default(true);
            $table->time('staff_punch_in_start')->nullable();
            $table->time('staff_punch_in_end')->nullable();
            $table->time('staff_punch_out_start')->nullable();
            $table->time('staff_punch_out_end')->nullable();
            
            // Missing geofence parameters added
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->integer('attendance_radius')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn([
                'staff_attendance_geolocation_enabled',
                'staff_punch_in_start',
                'staff_punch_in_end',
                'staff_punch_out_start',
                'staff_punch_out_end',
                'latitude',
                'longitude',
                'attendance_radius'
            ]);
        });
    }
};

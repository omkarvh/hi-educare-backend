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
        Schema::table('vehicles', function (Blueprint $table) {
            // Password for the driver app login
            $table->string('driver_password')->nullable()->after('driver_phone');
            // Status to check if the driver has started a trip in the app
            $table->boolean('is_trip_active')->default(false)->after('tracking_enabled');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['driver_password', 'is_trip_active']);
        });
    }
};
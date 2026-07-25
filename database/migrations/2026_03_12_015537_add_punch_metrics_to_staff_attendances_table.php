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
        Schema::table('staff_attendances', function (Blueprint $table) {
            $table->dateTime('punch_in_time')->nullable();
            $table->decimal('punch_in_lat', 10, 8)->nullable();
            $table->decimal('punch_in_lng', 11, 8)->nullable();
            $table->string('punch_in_ip', 45)->nullable();
            
            $table->dateTime('punch_out_time')->nullable();
            $table->decimal('punch_out_lat', 10, 8)->nullable();
            $table->decimal('punch_out_lng', 11, 8)->nullable();
            $table->string('punch_out_ip', 45)->nullable();
            
            $table->string('location_status')->nullable()->comment('Validates if the user was inside the radius');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('staff_attendances', function (Blueprint $table) {
            $table->dropColumn([
                'punch_in_time', 'punch_in_lat', 'punch_in_lng', 'punch_in_ip',
                'punch_out_time', 'punch_out_lat', 'punch_out_lng', 'punch_out_ip',
                'location_status'
            ]);
        });
    }
};

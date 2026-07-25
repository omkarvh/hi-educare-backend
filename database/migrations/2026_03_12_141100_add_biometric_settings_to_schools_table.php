<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            // Biometric-specific time windows (independent from staff app punch windows)
            $table->time('biometric_punch_in_start')->nullable();
            $table->time('biometric_punch_in_end')->nullable();
            $table->time('biometric_punch_out_start')->nullable();
            $table->time('biometric_punch_out_end')->nullable();

            // Late detection settings
            $table->time('school_start_time')->nullable();
            $table->unsignedInteger('late_grace_minutes')->default(30);
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn([
                'biometric_punch_in_start',
                'biometric_punch_in_end',
                'biometric_punch_out_start',
                'biometric_punch_out_end',
                'school_start_time',
                'late_grace_minutes',
            ]);
        });
    }
};

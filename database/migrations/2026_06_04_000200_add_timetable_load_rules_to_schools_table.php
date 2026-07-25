<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            // Optional timetable load limits per teacher (null = no limit).
            $table->unsignedTinyInteger('timetable_max_periods_per_day')->nullable()->after('id');
            $table->unsignedTinyInteger('timetable_max_consecutive_periods')->nullable()->after('timetable_max_periods_per_day');
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn(['timetable_max_periods_per_day', 'timetable_max_consecutive_periods']);
        });
    }
};

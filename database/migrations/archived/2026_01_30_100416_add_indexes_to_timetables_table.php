<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('timetables', function (Blueprint $table) {
            // Index for Teacher Double Booking Check (Find all slots for this teacher on this day/time)
            $table->index(['staff_id', 'day_of_week', 'time_slot_id'], 'idx_timetable_conflict_staff');

            // Index for Room Conflict Check
            $table->index(['room_number', 'day_of_week', 'time_slot_id'], 'idx_timetable_conflict_room');

            // Index for General Query Performance (Rendering the Timetable)
            // Existing queries: where('section_id', $id)
            $table->index(['section_id', 'day_of_week', 'time_slot_id'], 'idx_timetable_render');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('timetables', function (Blueprint $table) {
            $table->dropIndex('idx_timetable_conflict_staff');
            $table->dropIndex('idx_timetable_conflict_room');
            $table->dropIndex('idx_timetable_render');
        });
    }
};

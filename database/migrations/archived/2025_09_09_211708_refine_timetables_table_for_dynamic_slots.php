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
        // Step 1: Drop the old table completely to remove any problematic constraints.
        Schema::dropIfExists('timetables');

        // Step 2: Recreate the table with the new, refined, and ultra-flexible structure.
        Schema::create('timetables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('section_id')->constrained()->onDelete('cascade');
            $table->foreignId('subject_id')->constrained()->onDelete('cascade');
            $table->foreignId('staff_id')->constrained('staff')->onDelete('cascade');
            $table->foreignId('time_slot_id')->constrained()->onDelete('cascade'); // The new flexible field
            $table->string('day_of_week');
            $table->string('room_number')->nullable();
            $table->timestamps();

            // The new unique constraint based on time slots
            $table->unique(['section_id', 'day_of_week', 'time_slot_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('timetables');
    }
};
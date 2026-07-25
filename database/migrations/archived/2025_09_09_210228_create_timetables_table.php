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
        Schema::create('timetables', function (Blueprint $table) {
    $table->id();
    $table->foreignId('school_id')->constrained()->onDelete('cascade');
    $table->foreignId('section_id')->constrained()->onDelete('cascade');
    $table->foreignId('subject_id')->constrained()->onDelete('cascade');
    $table->foreignId('staff_id')->constrained('staff')->onDelete('cascade'); // The teacher for this period
    $table->string('day_of_week'); // e.g., Monday, Tuesday
    $table->time('start_time');
    $table->time('end_time');
    $table->string('room_number')->nullable();
    $table->timestamps();
    // A section can only have one subject at a specific time on a specific day
    $table->unique(['section_id', 'day_of_week', 'start_time']);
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

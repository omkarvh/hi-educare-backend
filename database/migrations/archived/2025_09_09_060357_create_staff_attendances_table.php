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
        Schema::create('staff_attendances', function (Blueprint $table) {
    $table->id();
    $table->foreignId('school_id')->constrained()->onDelete('cascade');
    $table->foreignId('staff_id')->constrained()->onDelete('cascade');
    $table->date('attendance_date');
    $table->string('status')->comment('e.g., Present, Absent, Late, Half Day');
    $table->text('note')->nullable();
    $table->timestamps();
    // Ensure one staff member can only have one attendance record per day
    $table->unique(['staff_id', 'attendance_date']);
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('staff_attendances');
    }
};

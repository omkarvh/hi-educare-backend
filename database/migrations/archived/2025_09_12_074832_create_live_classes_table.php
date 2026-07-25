<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('school_class_id')->constrained()->onDelete('cascade');
            $table->foreignId('section_id')->constrained()->onDelete('cascade');
            $table->foreignId('staff_id')->constrained()->onDelete('cascade'); // The teacher hosting
            $table->foreignId('subject_id')->constrained()->onDelete('cascade');
            
            $table->string('title');
            $table->dateTime('start_time');
            $table->integer('duration_minutes');
            $table->text('meeting_link');
            $table->text('description')->nullable(); // For Meeting ID, Passcode, etc.
            $table->text('recording_link')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('live_classes');
    }
};
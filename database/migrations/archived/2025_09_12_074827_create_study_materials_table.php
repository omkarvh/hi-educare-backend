<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('subject_id')->constrained()->onDelete('cascade');
            // Link to a specific topic in the syllabus
            $table->foreignId('syllabus_id')->constrained('syllabuses')->onDelete('cascade');
            
            $table->string('title');
            // 'file', 'video_link', 'other_link'
            $table->string('type'); 
            $table->text('content'); // Will store file path or URL
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_materials');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->string('name'); // e.g., A+, A, B+
            $table->decimal('min_percentage', 5, 2); // The minimum percentage for this grade
            $table->decimal('max_percentage', 5, 2); // The maximum percentage for this grade
            $table->text('description')->nullable(); // e.g., Outstanding, Excellent, Good
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
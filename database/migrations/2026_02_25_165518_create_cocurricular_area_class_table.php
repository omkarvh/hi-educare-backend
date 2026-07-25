<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cocurricular_area_class', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cocurricular_area_id')->constrained()->onDelete('cascade');
            $table->foreignId('school_class_id')->constrained()->onDelete('cascade');
            $table->unique(['cocurricular_area_id', 'school_class_id'], 'cocurricular_class_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cocurricular_area_class');
    }
};

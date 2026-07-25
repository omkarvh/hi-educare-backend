<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cbc_track_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cbc_track_id')->constrained('cbc_tracks')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_compulsory')->default(false);
            $table->timestamps();

            $table->unique(['cbc_track_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cbc_track_subjects');
    }
};

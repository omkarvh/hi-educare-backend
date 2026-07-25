<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cbc_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cbc_pathway_id')->constrained('cbc_pathways')->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();

            $table->index(['school_id', 'cbc_pathway_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cbc_tracks');
    }
};

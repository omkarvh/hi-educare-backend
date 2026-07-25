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
        Schema::create('ready_templates', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->text('content'); // The HTML content
    $table->string('thumbnail_url')->nullable(); // URL to a preview image
    $table->timestamps();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ready_templates');
    }
};

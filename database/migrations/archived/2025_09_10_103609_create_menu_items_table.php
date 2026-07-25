<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
public function up(): void {
    Schema::create('menu_items', function (Blueprint $table) {
        $table->id();
        $table->string('title');
        $table->string('url');
        $table->integer('order')->default(0);
        $table->boolean('is_button')->default(false); // For CTAs like "Start Trial"
        $table->boolean('is_visible')->default(true);
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};

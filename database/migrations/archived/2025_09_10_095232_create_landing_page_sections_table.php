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
    Schema::create('landing_page_sections', function (Blueprint $table) {
        $table->id();
        $table->string('section_type'); // e.g., 'hero', 'features', 'pricing', 'faq', 'cta'
        $table->string('title')->nullable();
        $table->text('subtitle')->nullable();
        $table->longText('content')->nullable(); // Can store JSON for complex data
        $table->string('background_image')->nullable();
        $table->string('background_color')->default('#FFFFFF');
        $table->integer('order')->default(0); // For reordering sections
        $table->boolean('is_visible')->default(true);
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('landing_page_sections');
    }
};

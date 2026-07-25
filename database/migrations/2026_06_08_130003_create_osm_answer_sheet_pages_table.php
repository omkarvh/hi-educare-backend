<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Logical page index for an answer sheet. PDF pages are rendered client-side
 * from the original file (no server-side rasterization) — this row exists so
 * annotations can FK to a stable page id. Only image uploads carry image_path.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('osm_answer_sheet_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('osm_answer_sheet_id')->constrained('osm_answer_sheets')->cascadeOnDelete();

            $table->unsignedInteger('page_number');
            $table->enum('source_type', ['pdf_page', 'image'])->default('pdf_page');
            $table->string('image_path')->nullable();

            $table->timestamps();

            $table->unique(['osm_answer_sheet_id', 'page_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('osm_answer_sheet_pages');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Canvas annotations (Phase 2 feature — schema created now). Coordinates are
 * stored as PERCENTAGES of page dimensions in `data`, so they render correctly
 * at any zoom / DPI / screen size.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('osm_annotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('osm_answer_sheet_page_id')->constrained('osm_answer_sheet_pages')->cascadeOnDelete();
            $table->foreignId('osm_question_id')->nullable()->constrained('osm_questions')->nullOnDelete();

            $table->enum('type', ['tick', 'cross', 'underline', 'circle', 'text', 'highlight', 'stamp']);
            $table->json('data'); // {xPct,yPct,wPct,hPct,text,color,...}

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('osm_answer_sheet_page_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('osm_annotations');
    }
};

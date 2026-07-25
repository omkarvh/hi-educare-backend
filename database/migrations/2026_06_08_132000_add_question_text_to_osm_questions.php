<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds rich-text question content to OSM questions.
 *
 * `question_label` was the only place to describe a question and is a short
 * VARCHAR(255) — useless for real exam questions (math, formatting, sub-parts,
 * images). `question_text` holds the full Summernote HTML; `question_label`
 * stays as an optional short heading. Backward compatible: existing rows simply
 * have a null question_text.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('osm_questions', function (Blueprint $table) {
            $table->longText('question_text')->nullable()->after('question_label');
        });
    }

    public function down(): void
    {
        Schema::table('osm_questions', function (Blueprint $table) {
            $table->dropColumn('question_text');
        });
    }
};

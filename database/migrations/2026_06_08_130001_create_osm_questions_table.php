<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * OSM question-paper structure: each question and its marks. Self-referential
 * parent_question_id + group/choose fields future-proof for sub-questions and
 * "attempt any N of M" schemes without a later migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('osm_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('osm_session_id')->constrained('osm_sessions')->cascadeOnDelete();

            $table->string('question_number'); // "1", "2a", "2b"
            $table->string('question_label')->nullable();
            $table->decimal('max_marks', 6, 2);
            $table->decimal('min_marks', 6, 2)->default(0);
            $table->boolean('is_compulsory')->default(true);

            $table->foreignId('parent_question_id')->nullable()->constrained('osm_questions')->cascadeOnDelete();
            $table->string('group_label')->nullable();
            $table->unsignedSmallInteger('choose_count')->nullable();

            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['osm_session_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('osm_questions');
    }
};

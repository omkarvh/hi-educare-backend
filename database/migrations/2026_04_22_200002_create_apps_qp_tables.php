<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apps_qp_questions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('subject_id');
            $table->unsignedBigInteger('class_id');
            $table->string('chapter', 255)->nullable();
            $table->enum('question_type', [
                'mcq', 'true_false', 'fill_blank', 'match_column',
                'very_short', 'short', 'long', 'case_study', 'diagram', 'or',
            ]);
            $table->text('question_text_en')->nullable();
            $table->text('question_text_hi')->nullable();
            $table->decimal('marks', 4, 1);
            $table->enum('difficulty', ['easy', 'medium', 'hard'])->default('medium');
            $table->enum('bloom_level', [
                'remember', 'understand', 'apply', 'analyze', 'evaluate', 'create',
            ])->nullable();
            $table->string('image_path', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'subject_id', 'class_id'], 'qp_q_school_subj_class');
            $table->index(['school_id', 'question_type'], 'qp_q_school_type');
            $table->index(['school_id', 'difficulty'], 'qp_q_school_diff');
        });

        Schema::create('apps_qp_options', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('question_id');
            $table->string('option_key', 10);
            $table->text('option_text_en')->nullable();
            $table->text('option_text_hi')->nullable();
            $table->boolean('is_correct')->default(false);
            $table->integer('sort_order')->default(0);

            $table->foreign('question_id')
                ->references('id')->on('apps_qp_questions')
                ->cascadeOnDelete();
        });

        Schema::create('apps_qp_templates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable(); // null = global pre-built
            $table->string('name', 255);
            $table->enum('style_type', ['cbse', 'state_board', 'unit_test', 'olympiad', 'custom']);
            $table->json('config')->nullable();
            $table->string('preview_image', 500)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index('school_id', 'qp_tpl_school');
        });

        Schema::create('apps_qp_papers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('title', 500);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->unsignedBigInteger('class_id')->nullable();
            $table->string('exam_type', 100)->nullable();
            $table->integer('total_marks');
            $table->integer('duration_minutes')->nullable();
            $table->enum('language_mode', ['en', 'hi', 'bilingual'])->default('en');
            $table->unsignedBigInteger('template_id')->nullable();
            $table->string('set_label', 10)->nullable();
            $table->text('instructions_en')->nullable();
            $table->text('instructions_hi')->nullable();
            $table->unsignedBigInteger('generated_by')->nullable();
            $table->string('pdf_path', 500)->nullable();
            $table->string('answer_key_path', 500)->nullable();
            $table->timestamps();

            $table->index(['school_id', 'subject_id', 'class_id'], 'qp_p_school_subj_class');

            $table->foreign('template_id')
                ->references('id')->on('apps_qp_templates')
                ->nullOnDelete();
        });

        Schema::create('apps_qp_paper_sections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('paper_id');
            $table->string('section_label', 10);
            $table->string('section_title_en', 255)->nullable();
            $table->string('section_title_hi', 255)->nullable();
            $table->string('question_type', 50)->nullable();
            $table->decimal('marks_per_question', 4, 1)->nullable();
            $table->integer('question_count')->default(0);
            $table->text('instructions_en')->nullable();
            $table->text('instructions_hi')->nullable();
            $table->integer('sort_order')->default(0);

            $table->foreign('paper_id')
                ->references('id')->on('apps_qp_papers')
                ->cascadeOnDelete();
        });

        Schema::create('apps_qp_paper_questions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('paper_id');
            $table->unsignedBigInteger('section_id');
            $table->unsignedBigInteger('question_id');
            $table->integer('question_number')->default(0);
            $table->decimal('marks_override', 4, 1)->nullable();
            $table->boolean('is_or_pair')->default(false);
            $table->integer('or_group_id')->nullable();

            $table->foreign('paper_id')
                ->references('id')->on('apps_qp_papers')
                ->cascadeOnDelete();
            $table->foreign('section_id')
                ->references('id')->on('apps_qp_paper_sections')
                ->cascadeOnDelete();
            $table->foreign('question_id')
                ->references('id')->on('apps_qp_questions')
                ->cascadeOnDelete();
        });

        Schema::create('apps_qp_imports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('filename', 500);
            $table->integer('total_rows')->default(0);
            $table->integer('imported_count')->default(0);
            $table->integer('failed_count')->default(0);
            $table->json('error_log')->nullable();
            $table->unsignedBigInteger('imported_by')->nullable();
            $table->timestamps();

            $table->index('school_id', 'qp_imp_school');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apps_qp_imports');
        Schema::dropIfExists('apps_qp_paper_questions');
        Schema::dropIfExists('apps_qp_paper_sections');
        Schema::dropIfExists('apps_qp_papers');
        Schema::dropIfExists('apps_qp_templates');
        Schema::dropIfExists('apps_qp_options');
        Schema::dropIfExists('apps_qp_questions');
    }
};

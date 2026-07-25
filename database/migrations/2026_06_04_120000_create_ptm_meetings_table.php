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
        Schema::create('ptm_meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->nullable()->constrained()->nullOnDelete();

            $table->string('title');
            $table->text('description')->nullable();

            // scope: whole-school PTM, a single class, or a single section.
            $table->enum('scope', ['school', 'class', 'section'])->default('class');
            $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();

            $table->date('meeting_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();

            // mode: future-proofs for remote / hybrid PTMs.
            $table->enum('mode', ['in_person', 'online', 'hybrid'])->default('in_person');
            $table->string('venue')->nullable();
            $table->string('online_link')->nullable();

            $table->enum('status', ['draft', 'scheduled', 'notified', 'in_progress', 'completed', 'cancelled'])
                ->default('draft');

            $table->foreignId('created_by')->nullable()->constrained('staff')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'academic_session_id', 'meeting_date']);
            $table->index(['school_class_id', 'section_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ptm_meetings');
    }
};

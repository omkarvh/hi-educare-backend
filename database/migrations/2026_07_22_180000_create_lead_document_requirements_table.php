<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lead Management (Phase 2) — the configurable required-document checklist.
 *
 * Schools define what applicants must submit (birth certificate, previous
 * marksheet, ID proof…). `school_class_id` null = required for all classes,
 * set = required only for that class (e.g. "Class 10 marksheet" for Class 11).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_document_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('description')->nullable();
            $table->boolean('is_required')->default(true);
            $table->foreignId('school_class_id')->nullable()->constrained('school_classes')->nullOnDelete();
            $table->json('allowed_types')->nullable();          // e.g. ["pdf","jpg","png"]
            $table->unsignedSmallInteger('max_size_mb')->default(5);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['school_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_document_requirements');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lead Management (Phase 2) — per-lead document uploads + verification.
 *
 * Files land in the private `admission_documents` prefix (PII → signed URLs via
 * App\Support\Media). On conversion, verified docs are copied into StudentDocument.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('admission_enquiry_id')->constrained('admission_enquiries')->onDelete('cascade');
            $table->foreignId('lead_document_requirement_id')->nullable()
                ->constrained('lead_document_requirements')->nullOnDelete();
            $table->string('label');
            $table->string('file_path');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note')->nullable();
            $table->timestamps();

            $table->index(['admission_enquiry_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_documents');
    }
};

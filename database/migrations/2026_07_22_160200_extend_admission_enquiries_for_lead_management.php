<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lead Management (Phase 0) — turn the existing `admission_enquiries` record
 * into a full Lead without renaming it (it stays wired into /apply, website
 * capture, and the ack notification). All columns are additive + nullable, so
 * this is data-loss-free and back-compatible with the current enum `status`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_enquiries', function (Blueprint $table) {
            // Structured source (legacy `source` string kept as a snapshot).
            $table->foreignId('admission_source_id')->nullable()->after('source')
                ->constrained('lead_sources')->nullOnDelete();

            // Session + target class the applicant applies for.
            $table->foreignId('academic_session_id')->nullable()->after('admission_source_id')
                ->constrained('academic_sessions')->nullOnDelete();
            $table->foreignId('school_class_id')->nullable()->after('academic_session_id')
                ->constrained('school_classes')->nullOnDelete();

            // Pipeline position (coarse `status` enum still derived from stage kind).
            $table->foreignId('pipeline_stage_id')->nullable()->after('status')
                ->constrained('lead_pipeline_stages')->nullOnDelete();

            // The conversion bridge → real student.
            $table->foreignId('converted_student_id')->nullable()->after('pipeline_stage_id')
                ->constrained('students')->nullOnDelete();
            $table->timestamp('converted_at')->nullable()->after('converted_student_id');

            // Public tracking id + funnel metadata.
            $table->string('application_no')->nullable()->after('converted_at');
            $table->date('expected_join_date')->nullable()->after('application_no');
            $table->string('lost_reason')->nullable()->after('expected_join_date');

            // Lead scoring (populated later by the deferred AI/heuristic layer).
            $table->unsignedTinyInteger('lead_score')->nullable()->after('lost_reason');
            $table->enum('lead_temperature', ['hot', 'warm', 'cold'])->nullable()->after('lead_score');

            // Source attribution for online capture.
            $table->string('utm_source')->nullable()->after('lead_temperature');
            $table->string('utm_medium')->nullable()->after('utm_source');
            $table->string('utm_campaign')->nullable()->after('utm_medium');

            $table->index(['school_id', 'pipeline_stage_id']);
            $table->index(['school_id', 'application_no']);
        });
    }

    public function down(): void
    {
        Schema::table('admission_enquiries', function (Blueprint $table) {
            $table->dropIndex(['school_id', 'pipeline_stage_id']);
            $table->dropIndex(['school_id', 'application_no']);

            $table->dropConstrainedForeignId('admission_source_id');
            $table->dropConstrainedForeignId('academic_session_id');
            $table->dropConstrainedForeignId('school_class_id');
            $table->dropConstrainedForeignId('pipeline_stage_id');
            $table->dropConstrainedForeignId('converted_student_id');

            $table->dropColumn([
                'converted_at', 'application_no', 'expected_join_date', 'lost_reason',
                'lead_score', 'lead_temperature', 'utm_source', 'utm_medium', 'utm_campaign',
            ]);
        });
    }
};

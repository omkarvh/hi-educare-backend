<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lead Management (Phase B of docs/lead-to-admission-capture-plan.md) — the
 * admission application attached to a lead.
 *
 * One row per lead. The answers live in a JSON `data` column keyed by
 * App\Support\Lead\ApplicationSchema field keys, NOT in columns: the field set
 * is configurable and will keep growing, and columns here would drift from the
 * students table forever. Reporting is served by the cached completeness_pct +
 * missing_required, plus JSON path queries when something needs more.
 *
 * `form_version` records which catalogue version captured the answers, so the
 * catalogue can grow without making old applications unreadable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->foreignId('admission_enquiry_id')->unique()
                ->constrained('admission_enquiries')->onDelete('cascade');

            $table->json('data')->nullable();
            $table->unsignedTinyInteger('completeness_pct')->default(0);
            $table->json('missing_required')->nullable();
            $table->unsignedSmallInteger('form_version')->default(1);

            $table->enum('submitted_via', ['staff', 'public_apply', 'parent_link', 'import'])->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();

            // Declaration + signature land here in Phase D; the columns exist now
            // so the public/parent surfaces do not need a second migration.
            $table->timestamp('declaration_accepted_at')->nullable();
            $table->string('signature_path')->nullable();

            $table->timestamps();

            $table->index(['school_id', 'completeness_pct']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_applications');
    }
};

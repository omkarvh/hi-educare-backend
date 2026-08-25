<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Accepted exceptions to validator findings.
 *
 * Real compliance always has legitimate exceptions — a student genuinely has no
 * Aadhaar yet, a teacher's TET is exempt under a state rule. Without somewhere
 * to record that, the validator permanently shows errors nobody can clear, the
 * readiness score is permanently wrong, and people learn to ignore the screen.
 *
 * Waivers live in their OWN table because runAndStore() deletes and rewrites
 * compliance_rule_results on every run — a flag on the results row would be
 * destroyed by the next validation. The results table carries a denormalised
 * is_waived flag, re-applied from here after each run, so list queries and
 * counts stay single-table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_rule_waivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('applies_to', 16);      // student | staff
            $table->unsignedBigInteger('record_id');
            $table->string('rule_key', 64);
            $table->string('reason', 500);
            $table->foreignId('waived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('waived_at')->nullable();
            $table->date('expires_on')->nullable();  // optional review date
            $table->timestamps();

            $table->unique(['school_id', 'applies_to', 'record_id', 'rule_key'], 'crw_unique');
            $table->index(['school_id', 'applies_to', 'rule_key']);
        });

        Schema::table('compliance_rule_results', function (Blueprint $table) {
            // Denormalised from compliance_rule_waivers after every run.
            $table->boolean('is_waived')->default(false)->after('severity');
            $table->index(['school_id', 'applies_to', 'is_waived'], 'crr_waived_idx');
        });
    }

    public function down(): void
    {
        Schema::table('compliance_rule_results', function (Blueprint $table) {
            $table->dropIndex('crr_waived_idx');
            $table->dropColumn('is_waived');
        });

        Schema::dropIfExists('compliance_rule_waivers');
    }
};

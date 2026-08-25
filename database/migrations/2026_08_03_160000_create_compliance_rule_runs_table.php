<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A log of every validator run.
 *
 * compliance_rule_results only ever holds FINDINGS, so a run that found nothing
 * left no trace — "data is clean" and "nobody has ever checked" both looked like
 * zero rows. That is exactly the distinction an inspection cares about, and the
 * dashboard was silently treating the second as the first.
 *
 * It also gives the module an audit trail of its own work: who ran what, when,
 * over how many records, and what came back.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_rule_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('applies_to', 16);            // student | staff
            $table->unsignedInteger('records_checked')->default(0);
            $table->unsignedInteger('errors')->default(0);
            $table->unsignedInteger('warnings')->default(0);
            $table->foreignId('ran_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ran_at')->nullable();
            $table->timestamps();

            $table->index(['school_id', 'applies_to', 'ran_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_rule_runs');
    }
};

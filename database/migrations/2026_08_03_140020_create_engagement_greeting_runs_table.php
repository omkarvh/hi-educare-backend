<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audit + idempotency ledger for every auto-send (birthday / festival). The
 * unique key (school_id, kind, subject_type, subject_id, run_date) makes a
 * re-run safe — the same discipline the biometric punch dedup uses — so a
 * scheduler retry never double-sends a card.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('engagement_greeting_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 32);                       // birthday | festival
            $table->string('subject_type', 64)->nullable();  // student | staff | festival
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->date('run_date');
            $table->foreignId('generated_document_id')->nullable()->constrained()->nullOnDelete();
            $table->json('channels_sent')->nullable();        // ['push','whatsapp','email']
            $table->string('status')->default('pending');     // pending | sent | skipped | failed
            $table->text('error')->nullable();
            $table->timestamps();

            $table->unique(
                ['school_id', 'kind', 'subject_type', 'subject_id', 'run_date'],
                'engagement_greeting_runs_idem_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('engagement_greeting_runs');
    }
};

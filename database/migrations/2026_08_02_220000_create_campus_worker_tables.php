<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Campus Workers — see docs/campus-workers-plan.md (W1).
 *
 * The third population on a campus: not staff (not employed, liability sits with the
 * agency) and not visitors (they come to work, not to meet someone, and they come again
 * tomorrow).
 *
 * A one-day electrician and a six-month housekeeping contract are the SAME record — only
 * `valid_to` differs. That is the whole design.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campus_workers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->string('worker_code', 40);

            $table->string('name');
            $table->string('phone', 20)->nullable();
            $table->string('photo')->nullable();

            // Plain string + datalist rather than a lookup table: a categories table would
            // cost a migration, model, CRUD screen, menu entry and seeder for eight words
            // nobody edits twice. Promote it later if a school actually asks.
            $table->string('category', 40)->default('other');

            $table->string('agency_name')->nullable();
            $table->string('agency_contact', 20)->nullable();
            $table->string('id_proof')->nullable();

            // Defaults to a single day — the one-off worker is the common case, and a
            // contract is the same row with a later end date.
            $table->date('valid_from');
            $table->date('valid_to');

            $table->boolean('police_verified')->default(false);
            $table->date('police_verified_on')->nullable();
            $table->string('police_document')->nullable();

            // active | blocked only. `expired` is NOT a status — it is derived from
            // valid_to < today. A stored expiry needs a nightly job to stay honest, and a
            // job that silently fails means an expired worker still scans green at the
            // gate. Derived cannot drift.
            $table->string('status', 10)->default('active');

            $table->text('notes')->nullable();
            $table->char('verify_token', 32)->nullable()->unique();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['school_id', 'worker_code']);
            $table->index(['school_id', 'status']);
            $table->index(['school_id', 'valid_to']);
        });

        Schema::create('campus_worker_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campus_worker_id')->constrained()->cascadeOnDelete();

            $table->date('log_date');
            $table->timestamp('in_at')->nullable();
            $table->timestamp('out_at')->nullable();
            $table->foreignId('in_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('out_by_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('gate_name', 60)->nullable();
            $table->string('source', 20)->default('gate_terminal');

            $table->timestamps();

            // One row per worker per day. Doubles as the duplicate-scan guard: a second
            // scan the same day fills out_at rather than creating a row.
            $table->unique(['campus_worker_id', 'log_date']);
            $table->index(['school_id', 'log_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campus_worker_logs');
        Schema::dropIfExists('campus_workers');
    }
};

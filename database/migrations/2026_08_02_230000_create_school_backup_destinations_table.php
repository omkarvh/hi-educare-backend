<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-school off-site backup destinations — see docs/per-school-offsite-backup-plan.md (Phase 1).
 *
 * Each SCHOOL connects its OWN storage (Cloudflare R2 / Backblaze B2 / Telegram bot) so a copy
 * of the nightly backup leaves the server to storage the school controls. This is ADDITIVE to
 * the operator's global S3 (Infrastructure Center) — a separate, per-tenant safety layer.
 *
 * Credentials live in the `config` column, which the model casts `encrypted:array`: the whole
 * blob is encrypted at rest via APP_KEY. Nothing sensitive is ever stored in plaintext here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_backup_destinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();

            // r2 | b2 | telegram. Kept as a plain string (not enum) so adding a provider later
            // is a code change, not a migration.
            $table->string('driver', 20);

            // User-friendly name shown in the list, e.g. "My Cloudflare R2".
            $table->string('label');

            // Encrypted credential blob (encrypted:array cast on the model). Shape per driver:
            //   r2:       account_id, access_key_id, secret_access_key, bucket, prefix?
            //   b2:       key_id, application_key, bucket, endpoint, region, prefix?
            //   telegram: bot_token, chat_id
            $table->text('config');

            $table->boolean('enabled')->default(true);

            // How many off-site copies to keep per destination. Retention runs remotely after
            // each successful upload. Default 14 (~2 weeks; ~250 MB on a 10 GB free tier).
            $table->unsignedInteger('retention_keep')->default(14);

            // Last outcome, for the status chips in the UI. Errors are friendly + ErrorId-tagged
            // by the push engine (Phase 2) — never raw stack traces or credentials.
            $table->timestamp('last_success_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('last_error_at')->nullable();

            $table->timestamps();

            // A school may configure more than one destination of the same driver (e.g. two
            // buckets), so no unique constraint on driver — just scoped lookup indexes.
            $table->index(['school_id', 'enabled']);
            $table->index(['school_id', 'driver']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_backup_destinations');
    }
};

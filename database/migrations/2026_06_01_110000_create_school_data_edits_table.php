<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Audit log for manual edits made through the per-school Data Explorer editor (P3+).
 *
 * Purpose-built so EVERY scoped table can be logged uniformly — including tables that
 * have no Eloquent model — capturing the full before/after of each change plus who did
 * it and why. Created now (schema-only) so the read-only explorer and the later editor
 * phase build on a stable target. No writes occur against it until the editor ships.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_data_edits', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->index();
            $table->string('target_table');
            $table->string('target_pk')->nullable();           // string to allow non-integer keys
            $table->enum('operation', ['update', 'insert', 'delete']);
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->json('changed_columns')->nullable();
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('performed_by')->nullable(); // superadmin user id
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index(['target_table', 'target_pk']);
            $table->index(['school_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_data_edits');
    }
};

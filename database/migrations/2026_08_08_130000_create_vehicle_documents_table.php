<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vehicle paperwork and its expiry (plan §4.7).
 *
 * The plan's own note: "this alone sells the module". Insurance, fitness,
 * permit and PUC all expire on fixed dates, running a bus on a lapsed one is a
 * legal problem for the school rather than an inconvenience, and today every
 * school tracks it on paper or in somebody's head.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();

            // rc | insurance | fitness | permit | puc | tax | other
            $table->string('type', 20);
            $table->string('number', 100)->nullable();
            $table->date('issued_on')->nullable();

            // Nullable because an RC book does not expire. Everything else does,
            // and a null here simply means "never chase me about this one".
            $table->date('expires_on')->nullable();

            $table->string('file_path')->nullable();

            // How many days before expiry the reminders start. Per-document so a
            // school can give itself six weeks for a permit renewal that takes
            // six weeks, and one week for something it can do online.
            $table->unsignedSmallInteger('reminder_days')->default(30);

            $table->text('notes')->nullable();

            // Set by the reminder command. Its ONLY job is dedupe: the command
            // runs daily and must not send the same warning every morning for a
            // month. Cleared whenever the document is renewed.
            $table->date('last_reminded_on')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['school_id', 'vehicle_id']);
            // Drives both the expiry dashboard and the reminder sweep.
            $table->index(['school_id', 'expires_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_documents');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lead Management (Phase C) — per-school OVERRIDES of the application field
 * catalogue's parent-facing defaults.
 *
 * Deliberately an overrides table, not a seeded copy of the catalogue: a row
 * only exists where a school disagrees with the default. That way a field added
 * to ApplicationSchema later is immediately live for every existing school,
 * instead of being invisible until someone re-runs a seeder — the exact failure
 * mode a mirrored config table produces.
 *
 * `field_key` is a catalogue key. Unknown keys (a field later removed from the
 * catalogue) are simply ignored by the resolver — never a hard error.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_application_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->onDelete('cascade');
            $table->string('field_key', 64);

            // Shown to parents (self-fill link + public form)?
            $table->boolean('show_on_public')->default(true);
            // Must the PARENT answer it before submitting? Distinct from the
            // catalogue's `required`, which means "required to admit".
            $table->boolean('is_required')->default(false);

            $table->timestamps();

            $table->unique(['school_id', 'field_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_application_fields');
    }
};

<?php

declare(strict_types=1);

use App\Models\School;
use App\Services\Lead\LeadDefaults;
use Illuminate\Database\Migrations\Migration;

/**
 * Lead Management (Phase 0) — backfill default sources + pipeline stages for
 * every existing school. Idempotent (LeadDefaults uses firstOrCreate). Newly
 * provisioned schools get their defaults lazily on first Lead-module use.
 *
 * Runs with no authenticated user, so SchoolScope is inert and school_id is set
 * explicitly inside LeadDefaults — see App\Services\Lead\LeadDefaults.
 */
return new class extends Migration
{
    public function up(): void
    {
        School::query()->select('id')->orderBy('id')->chunk(200, function ($schools) {
            foreach ($schools as $school) {
                LeadDefaults::ensureForSchool((int) $school->id);
            }
        });
    }

    public function down(): void
    {
        // Non-destructive: leave seeded sources/stages in place. Dropping the
        // tables (previous migrations' down()) removes this data if truly reversing.
    }
};

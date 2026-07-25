<?php

use App\Models\School;
use App\Scopes\SchoolScope;
use Database\Seeders\AccountGroupSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Cut-over (D5): provision the Chart of Accounts for every existing school so
 * the whole accounting upgrade lands with a single `php artisan migrate`.
 *
 * Idempotent — AccountGroupSeeder::seedForSchool() only creates what's missing,
 * so this migration is safe to re-run and new schools simply get re-checked.
 */
return new class extends Migration
{
    public function up(): void
    {
        School::query()
            ->withoutGlobalScope(SchoolScope::class)
            ->orderBy('id')
            ->each(function (School $school) {
                AccountGroupSeeder::seedForSchool($school->id);
            });
    }

    public function down(): void
    {
        // No-op: the schema migrations that create the accounting tables own
        // teardown. Deleting seeded ledgers here would cascade into posted
        // journal entries, so we never destroy financial data on rollback.
    }
};

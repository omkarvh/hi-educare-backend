<?php

namespace App\Console\Commands;

use App\Services\Tenancy\SchoolDataMap;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Sweeps the database for tenant rows whose `school_id` points to a school that no longer
 * exists (or never existed — e.g. demo-seed fixtures with a hardcoded fake id), plus any
 * dependent rows orphaned by those.
 *
 * Uses {@see SchoolDataMap} so the tenant boundary matches backup/restore/explorer and the
 * SchoolPurgeService. Dry-run by default; pass --force to actually delete.
 *
 *   php artisan schools:purge-orphans            # report only
 *   php artisan schools:purge-orphans --force    # delete
 */
class PurgeOrphanSchoolData extends Command
{
    protected $signature = 'schools:purge-orphans {--force : Actually delete (otherwise dry-run report only)}';

    protected $description = 'Find and optionally delete tenant/dependent rows referencing schools that no longer exist.';

    public function handle(SchoolDataMap $map): int
    {
        $liveSchoolIds = DB::table('schools')->pluck('id')->all();
        $this->info('Live schools: ' . count($liveSchoolIds) . (empty($liveSchoolIds) ? '' : ' [' . implode(',', $liveSchoolIds) . ']'));

        // 1. Tenant tables: rows whose school_id is not a live school.
        $tenantOrphans = [];
        foreach ($map->tenantTables() as $table) {
            $n = DB::table($table)
                ->whereNotNull('school_id')
                ->when(! empty($liveSchoolIds), fn ($q) => $q->whereNotIn('school_id', $liveSchoolIds))
                ->count();
            if ($n > 0) {
                $tenantOrphans[$table] = $n;
            }
        }

        // 2. Dependent tables: rows with a DANGLING foreign key — the parent row no longer
        //    exists. This is school-agnostic on purpose: a dependent row tied to a global /
        //    superadmin parent (e.g. a blog_post by a superadmin, whose school_id is NULL) is
        //    NOT an orphan. Only a missing parent makes it one.
        $excluded = array_flip(SchoolDataMap::EXCLUDED_TABLES);
        $dependentOrphans = [];
        foreach ($map->dependentOnlyTables() as $table => $mapping) {
            if (isset($excluded[$table])) {
                continue; // framework tables (sessions, …) are not tenant data
            }
            $fkColumn = array_key_first($mapping);
            $parentTable = $mapping[$fkColumn];

            $n = $this->danglingQuery($table, $fkColumn, $parentTable)->count();
            if ($n > 0) {
                $dependentOrphans[$table] = ['column' => $fkColumn, 'parent' => $parentTable, 'count' => $n];
            }
        }

        $tenantTotal = array_sum($tenantOrphans);
        $dependentTotal = array_sum(array_column($dependentOrphans, 'count'));

        if ($tenantTotal === 0 && $dependentTotal === 0) {
            $this->info('No orphaned rows found — database is clean.');
            return self::SUCCESS;
        }

        $this->newLine();
        $this->warn('Orphaned rows detected:');
        foreach ($tenantOrphans as $table => $n) {
            $this->line(sprintf('  [tenant]    %-30s %d', $table, $n));
        }
        foreach ($dependentOrphans as $table => $info) {
            $this->line(sprintf('  [dependent] %-30s %d', $table, $info['count']));
        }
        $this->newLine();
        $this->line('Total orphan rows: ' . ($tenantTotal + $dependentTotal));

        if (! $this->option('force')) {
            $this->newLine();
            $this->comment('Dry-run only. Re-run with --force to delete these rows.');
            return self::SUCCESS;
        }

        $deleted = 0;
        DB::transaction(function () use ($map, $liveSchoolIds, $tenantOrphans, &$deleted) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            try {
                // 1. Tenant orphans (school_id not a live school).
                foreach (array_keys($tenantOrphans) as $table) {
                    $deleted += DB::table($table)
                        ->whereNotNull('school_id')
                        ->when(! empty($liveSchoolIds), fn ($q) => $q->whereNotIn('school_id', $liveSchoolIds))
                        ->delete();
                }

                // 2. Re-sweep dangling dependents (twice — the first pass may orphan
                //    deeper dependents now that step 1 + pass 1 removed their parents).
                $excluded = array_flip(SchoolDataMap::EXCLUDED_TABLES);
                for ($pass = 0; $pass < 2; $pass++) {
                    foreach ($map->dependentOnlyTables() as $table => $mapping) {
                        if (isset($excluded[$table])) {
                            continue;
                        }
                        $fkColumn = array_key_first($mapping);
                        $deleted += $this->danglingQuery($table, $fkColumn, $mapping[$fkColumn])->delete();
                    }
                }
            } finally {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        });

        $this->newLine();
        $this->info("Deleted {$deleted} orphaned row(s).");
        return self::SUCCESS;
    }

    /**
     * Rows in $table whose $fkColumn references a $parentTable row that no longer exists
     * (a dangling foreign key). NULL FKs are ignored.
     */
    private function danglingQuery(string $table, string $fkColumn, string $parentTable)
    {
        return DB::table($table)
            ->whereNotNull($fkColumn)
            ->whereNotExists(function ($q) use ($table, $fkColumn, $parentTable) {
                $q->select(DB::raw(1))
                    ->from($parentTable)
                    ->whereColumn($parentTable . '.id', $table . '.' . $fkColumn);
            });
    }
}

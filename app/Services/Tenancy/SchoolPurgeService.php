<?php

namespace App\Services\Tenancy;

use App\Models\School;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Orphan-free, complete purge of a single school's data.
 *
 * Unlike a plain `$school->delete()` (which depends on every table declaring an
 * ON DELETE CASCADE FK to `schools` — and 6 tenant tables don't), this drives deletion
 * from {@see SchoolDataMap}, the same schema-derived tenant boundary that BackupSchoolData,
 * RestoreSchoolData and the Data Explorer use. That guarantees the destroy path can never
 * drift from the backup boundary, and any future tenant table is covered automatically.
 *
 * Strategy:
 *   1. Collect physical file paths (schema-driven scan of file-ish columns).
 *   2. Resolve every dependent table's delete predicate WHILE the data is intact.
 *   3. With FK checks disabled (so ordering is irrelevant), delete dependent rows, then
 *      tenant rows, then the school master row — all scoped to this school only.
 *   4. Delete the collected files and the school's storage directories.
 */
class SchoolPurgeService
{
    /** Column names that hold a public-disk file path; scanned across tenant tables. */
    private const FILE_COLUMNS = [
        'photo', 'attachment', 'file_path', 'cover_image', 'proof_file',
        'signature', 'logo', 'favicon', 'image', 'preview_image', 'document', 'document_path',
    ];

    public function __construct(private SchoolDataMap $map) {}

    /**
     * @return array{tables:int,rows:int,files:int}
     */
    public function purge(School $school): array
    {
        $schoolId = (int) $school->id;
        $deletedRows = 0;
        $touchedTables = 0;

        $files = $this->collectFiles($school);

        DB::transaction(function () use ($schoolId, &$deletedRows, &$touchedTables) {
            // Resolve dependent predicates BEFORE any deletion (parent ids must still exist).
            $dependentPlan = [];
            foreach ($this->map->dependentOnlyTables() as $table => $mapping) {
                $fkColumn = array_key_first($mapping);
                $parentTable = $mapping[$fkColumn];
                $parentIds = $this->map->parentIdsRecursive($parentTable, $schoolId)->all();
                if (! empty($parentIds)) {
                    $dependentPlan[$table] = ['column' => $fkColumn, 'ids' => $parentIds];
                }
            }

            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            try {
                // 1. Dependent (no school_id) rows.
                foreach ($dependentPlan as $table => $plan) {
                    $n = DB::table($table)->whereIn($plan['column'], $plan['ids'])->delete();
                    if ($n > 0) {
                        $deletedRows += $n;
                        $touchedTables++;
                    }
                }

                // 2. Every tenant table (covers the 6 non-cascading orphans too).
                foreach ($this->map->tenantTables() as $table) {
                    $n = DB::table($table)->where('school_id', $schoolId)->delete();
                    if ($n > 0) {
                        $deletedRows += $n;
                        $touchedTables++;
                    }
                }

                // 3. The school master record.
                DB::table('schools')->where('id', $schoolId)->delete();
            } finally {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        });

        $this->deleteFiles($files, $schoolId);

        return ['tables' => $touchedTables, 'rows' => $deletedRows, 'files' => count($files)];
    }

    /**
     * Schema-driven collection of every public-disk file path owned by the school —
     * tenant tables, dependent tables, and the school's own branding assets.
     *
     * @return string[]
     */
    private function collectFiles(School $school): array
    {
        $schoolId = (int) $school->id;
        $paths = [];

        // Tenant tables: any file-ish column.
        foreach ($this->map->tenantTables() as $table) {
            $cols = array_values(array_intersect(self::FILE_COLUMNS, array_keys($this->map->tableColumns($table))));
            if (empty($cols)) {
                continue;
            }
            foreach (DB::table($table)->where('school_id', $schoolId)->get($cols) as $row) {
                foreach ($cols as $col) {
                    if (! empty($row->{$col})) {
                        $paths[] = $row->{$col};
                    }
                }
            }
        }

        // Dependent tables (e.g. student_documents, staff_documents, homework_submissions).
        foreach ($this->map->dependentOnlyTables() as $table => $mapping) {
            $cols = array_values(array_intersect(self::FILE_COLUMNS, array_keys($this->map->tableColumns($table))));
            if (empty($cols)) {
                continue;
            }
            try {
                foreach ($this->map->scopedQuery($table, $schoolId)->get($cols) as $row) {
                    foreach ($cols as $col) {
                        if (! empty($row->{$col})) {
                            $paths[] = $row->{$col};
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Unscopable in this schema — skip.
            }
        }

        // School's own assets (schools is excluded from tenant tables).
        foreach (['logo', 'favicon', 'signature'] as $col) {
            if (! empty($school->{$col})) {
                $paths[] = $school->{$col};
            }
        }

        return array_values(array_unique(array_filter($paths)));
    }

    /**
     * @param  string[]  $files
     */
    private function deleteFiles(array $files, int $schoolId): void
    {
        foreach ($files as $path) {
            try {
                // Resolve to wherever the file actually lives — private disk for
                // PII prefixes (documents, marksheets, …), public otherwise —
                // so a terminated school leaves nothing behind on either.
                Storage::disk(\App\Support\Media::existingDiskName($path))->delete($path);
            } catch (\Throwable $e) {
                // Non-existent / non-path value — ignore.
            }
        }

        Storage::disk('public')->deleteDirectory('schools/' . $schoolId);

        // Sensitive uploads kept on the PRIVATE 'local' disk (never the public one):
        // OSM answer-sheet scripts live under osm/{schoolId}/… — purge them too so a
        // terminated school leaves no student exam scripts behind on disk.
        Storage::disk('local')->deleteDirectory('osm/' . $schoolId);

        File::deleteDirectory(storage_path('app/backups/school-backups/school_' . $schoolId));
    }
}

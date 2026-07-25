<?php

namespace App\Services\Tenancy;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * SchoolDataMap — single source of truth for "which rows belong to a school" in the
 * shared multi-tenant database.
 *
 * It classifies every table into one of four buckets and knows how to scope a query to
 * a single school for the two that carry tenant data:
 *
 *   - TENANT      : has a `school_id` column. Scope = WHERE school_id = ?
 *   - DEPENDENT   : no `school_id`; reachable via FK chain(s) to a tenant table.
 *                   Scope = WHERE <fk> IN (parent ids of the school), resolved recursively.
 *   - BELONGS_TO  : global lookup rows referenced by a tenant FK (countries, states, …).
 *                   Shared across schools — NOT school-scopable (read-only in the explorer).
 *   - GLOBAL/EXCLUDED : framework + cross-tenant tables. Hidden from the per-school view.
 *
 * This class is the extracted, reusable core that BackupSchoolData, RestoreSchoolData and
 * the per-school Data Explorer all share, so they can never disagree on the tenant boundary.
 *
 * Schema-derived maps (tenant tables, FK scope, columns) are memoised per instance — they do
 * not change within a request. School-specific results (parent ids, row counts) are not cached.
 */
class SchoolDataMap
{
    public const CATEGORY_TENANT     = 'tenant';
    public const CATEGORY_DEPENDENT  = 'dependent';
    public const CATEGORY_BELONGS_TO = 'belongs_to';
    public const CATEGORY_GLOBAL     = 'global';

    /**
     * Tables with no `school_id` whose tenant scope is reached through an explicit FK.
     * The BFS in {@see dependentScope()} expands this seed set across the rest of the schema.
     */
    public const DEPENDENT_TABLES = [
        'payroll_items'             => ['payroll_id'               => 'payrolls'],
        'deposit_items'             => ['fee_deposit_id'           => 'fee_deposits'],
        'fee_group_fee_type'        => ['fee_group_id'             => 'fee_groups'],
        'student_session'           => ['student_id'               => 'students'],
        'model_has_roles'           => ['model_id'                 => 'users'],
        'model_has_permissions'     => ['model_id'                 => 'users'],
        'class_subject'             => ['school_class_id'          => 'school_classes'],
        'section_subject_staff'     => ['section_id'               => 'sections'],
        'report_card_exams'         => ['report_card_setup_id'     => 'report_card_setups'],
        'hostel_rooms'              => ['hostel_id'                => 'hostels'],
        'route_stops'               => ['transport_route_id'       => 'transport_routes'],
        'student_documents'         => ['student_id'               => 'students'],
        'staff_documents'           => ['staff_id'                 => 'staff'],
        'student_fee_discount'      => ['student_fee_id'           => 'student_fees'],
        'homework_submissions'      => ['homework_id'              => 'homework'],
        'custom_field_values'       => ['custom_field_id'          => 'custom_fields'],
        'student_elective_subjects' => ['student_id'               => 'students'],
        'online_exam_questions'     => ['online_exam_id'           => 'online_exams'],
        'online_exam_answers'       => ['online_exam_attempt_id'   => 'online_exam_attempts'],
        'cocurricular_area_class'   => ['cocurricular_area_id'     => 'cocurricular_areas'],
        'cbc_track_subjects'        => ['cbc_track_id'             => 'cbc_tracks'],
        'apps_qp_options'           => ['question_id'              => 'apps_qp_questions'],
        'apps_qp_paper_sections'    => ['paper_id'                 => 'apps_qp_papers'],
        'apps_qp_paper_questions'   => ['paper_id'                 => 'apps_qp_papers'],
        'biometric_device_users'    => ['biometric_device_id'      => 'biometric_devices'],
        'chatbot_messages'          => ['conversation_id'          => 'chatbot_conversations'],
        'chatbot_feedback'          => ['user_id'                  => 'users'],
        'kb_article_attachments'    => ['article_id'               => 'kb_articles'],
        'kb_article_feedback'       => ['article_id'               => 'kb_articles'],
        'kb_article_tag'            => ['article_id'               => 'kb_articles'],
        'kb_chatbot_messages'       => ['conversation_id'          => 'kb_chatbot_conversations'],
        'kb_chatbot_feedback'       => ['user_id'                  => 'users'],
        'notifications'             => ['notifiable_id'            => 'users'],
        'proximity_alerts'          => ['vehicle_id'               => 'vehicles'],
        'stop_arrivals'             => ['vehicle_id'               => 'vehicles'],
        'vehicle_trackings'         => ['vehicle_id'               => 'vehicles'],
    ];

    /** FK columns whose target table cannot be inferred from the column name alone. */
    public const FK_NAME_OVERRIDES = [
        'class_id'         => 'school_classes',
        'school_class_id'  => 'school_classes',
        'coordinator_id'   => 'staff',
        'class_teacher_id' => 'staff',
    ];

    /** Framework/system tables that are never real tenant data. */
    public const EXCLUDED_TABLES = [
        'schools',                  // Handled separately as master record
        'sessions',                 // Laravel framework session store
        'cache',                    // Laravel cache store
        'cache_locks',              // Laravel cache locks
        'jobs',                     // Laravel queue jobs
        'job_batches',              // Laravel job batches
        'failed_jobs',              // Laravel failed jobs
        'password_reset_tokens',    // Laravel password resets
        'personal_access_tokens',   // Sanctum tokens
        'migrations',               // Laravel migrations
    ];

    private string $dbName;

    /** @var array<string, array<string, string>> table => [column => type] */
    private array $columnCache = [];

    /** @var array<string, array<string, array>> table => [column => detailed meta] */
    private array $columnMetaCache = [];

    /** @var string[]|null Excluded-filtered list of tables that carry a school_id column. */
    private ?array $tenantTables = null;

    /** @var string[]|null All table names in the database (SHOW TABLES order). */
    private ?array $allTables = null;

    /** @var array<string, array<string, string>>|null table => [fkColumn => parentTable] */
    private ?array $dependentScope = null;

    /** @var array<string, array<string, string>>|null Full FK graph: table => [fkColumn => referencedTable] (formal + inferred). */
    private ?array $fkMap = null;

    public function __construct()
    {
        $this->dbName = DB::connection()->getConfig()['database'];
    }

    // ──────────────────────────────────────────────────────────────────────────
    //  Table classification
    // ──────────────────────────────────────────────────────────────────────────

    /** Every table name in the database, in SHOW TABLES order. */
    public function allTableNames(): array
    {
        if ($this->allTables === null) {
            $this->allTables = collect(DB::select('SHOW TABLES'))
                ->map(fn ($t) => current((array) $t))
                ->all();
        }
        return $this->allTables;
    }

    /** Tables that carry a `school_id` column, minus framework/system tables. */
    public function tenantTables(): array
    {
        if ($this->tenantTables === null) {
            $raw = collect(DB::select(
                "SELECT DISTINCT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND COLUMN_NAME = 'school_id'",
                [$this->dbName]
            ))->pluck('TABLE_NAME')->all();

            $this->tenantTables = array_values(array_diff($raw, self::EXCLUDED_TABLES));
        }
        return $this->tenantTables;
    }

    /** Tables that are neither tenant tables nor (implicitly) excluded — the global remainder. */
    public function globalTables(): array
    {
        return array_values(array_diff($this->allTableNames(), $this->tenantTables()));
    }

    /**
     * Full dependent-scope map: every table reachable via an FK chain back to a tenant
     * table, mapped to the single FK hop that links it to its parent.
     *
     * @return array<string, array<string, string>> table => [fkColumn => parentTable]
     */
    public function dependentScope(): array
    {
        if ($this->dependentScope !== null) {
            return $this->dependentScope;
        }

        $fkMap = $this->foreignKeyMap();

        // BFS outward from the tenant tables (+ explicit seeds) across the FK graph.
        $scope = [];
        $tenantTables = $this->tenantTables();
        $queue = $tenantTables;
        $processed = array_flip($tenantTables);

        foreach (self::DEPENDENT_TABLES as $table => $mapping) {
            $scope[$table] = $mapping;
            if (!isset($processed[$table])) {
                $queue[] = $table;
                $processed[$table] = true;
            }
        }

        while (!empty($queue)) {
            $parent = array_shift($queue);
            foreach ($fkMap as $child => $links) {
                foreach ($links as $col => $ref) {
                    if ($ref === $parent && !isset($processed[$child])) {
                        $scope[$child] = [$col => $parent];
                        $queue[] = $child;
                        $processed[$child] = true;
                    }
                }
            }
        }

        return $this->dependentScope = $scope;
    }

    /**
     * Dependent tables only (excludes any tenant table that may appear in the scope map).
     *
     * @return array<string, array<string, string>> table => [fkColumn => parentTable]
     */
    public function dependentOnlyTables(): array
    {
        $tenant = $this->tenantTables();
        return array_filter(
            $this->dependentScope(),
            fn ($table) => !in_array($table, $tenant, true),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * Full foreign-key graph: every `*_id` link in the schema, formal (declared) first
     * then inferred from naming conventions. This is the shared map the dependent-scope
     * BFS and the explorer's relation views are both built on.
     *
     * @return array<string, array<string, string>> table => [fkColumn => referencedTable]
     */
    public function foreignKeyMap(): array
    {
        if ($this->fkMap !== null) {
            return $this->fkMap;
        }

        // Formal FKs declared in the schema.
        $fkMap = [];
        foreach (DB::select("
            SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME IS NOT NULL
        ", [$this->dbName]) as $fk) {
            $fkMap[$fk->TABLE_NAME][$fk->COLUMN_NAME] = $fk->REFERENCED_TABLE_NAME;
        }

        $allTablesFlip = collect($this->allTableNames())->flip()->all();

        // Infer informal FKs from `*_id` column naming where no formal FK exists.
        foreach ($allTablesFlip as $tableName => $_) {
            foreach (array_keys($this->tableColumns($tableName)) as $colName) {
                if ($colName === 'school_id' || !str_ends_with($colName, '_id')) continue;
                if (isset($fkMap[$tableName][$colName])) continue;

                if ($colName === 'parent_id') {
                    $fkMap[$tableName][$colName] = $tableName;
                } elseif (isset(self::FK_NAME_OVERRIDES[$colName])) {
                    $fkMap[$tableName][$colName] = self::FK_NAME_OVERRIDES[$colName];
                } else {
                    $base = substr($colName, 0, -3);
                    foreach ([$base . 's', $base . 'es', $base] as $cand) {
                        if (isset($allTablesFlip[$cand])) {
                            $fkMap[$tableName][$colName] = $cand;
                            break;
                        }
                    }
                }
            }
        }

        return $this->fkMap = $fkMap;
    }

    /** The table an `*_id` column on $fromTable points to, or null if not a recognised FK. */
    public function referencedTable(string $fromTable, string $column): ?string
    {
        return $this->foreignKeyMap()[$fromTable][$column] ?? null;
    }

    /**
     * Outgoing FK columns of a table → their referenced tables.
     *
     * @return array<string, string> fkColumn => referencedTable
     */
    public function outgoingReferences(string $table): array
    {
        return $this->foreignKeyMap()[$table] ?? [];
    }

    /**
     * Tables that reference $table via a FK — i.e. its child relations.
     *
     * @return array<int, array{table: string, column: string}>
     */
    public function incomingReferences(string $table): array
    {
        $children = [];
        foreach ($this->foreignKeyMap() as $childTable => $links) {
            foreach ($links as $column => $ref) {
                if ($ref === $table) {
                    $children[] = ['table' => $childTable, 'column' => $column];
                }
            }
        }
        return $children;
    }

    /** Column => type map for a table (cached). Returns [] for unknown tables. */
    public function tableColumns(string $tableName): array
    {
        if (isset($this->columnCache[$tableName])) {
            return $this->columnCache[$tableName];
        }
        try {
            $result = [];
            foreach (DB::select("SHOW COLUMNS FROM `{$tableName}`") as $col) {
                $result[$col->Field] = $col->Type;
            }
            return $this->columnCache[$tableName] = $result;
        } catch (\Exception $e) {
            return $this->columnCache[$tableName] = [];
        }
    }

    /**
     * Full column metadata for a table — type, nullability, key, default, extra — as the
     * editor needs to validate inputs (which `tableColumns()` flattens away).
     *
     * @return array<string, array{type:string,null:bool,key:string,default:?string,extra:string}>
     */
    public function columnsDetailed(string $tableName): array
    {
        if (isset($this->columnMetaCache[$tableName])) {
            return $this->columnMetaCache[$tableName];
        }
        try {
            $out = [];
            foreach (DB::select("SHOW COLUMNS FROM `{$tableName}`") as $col) {
                $out[$col->Field] = [
                    'type'    => $col->Type,
                    'null'    => $col->Null === 'YES',
                    'key'     => $col->Key,
                    'default' => $col->Default,
                    'extra'   => $col->Extra,
                ];
            }
            return $this->columnMetaCache[$tableName] = $out;
        } catch (\Exception $e) {
            return $this->columnMetaCache[$tableName] = [];
        }
    }

    /**
     * Which bucket a table falls into.
     *
     * @return self::CATEGORY_*
     */
    public function categoryOf(string $table): string
    {
        if (in_array($table, self::EXCLUDED_TABLES, true)) {
            return self::CATEGORY_GLOBAL;
        }
        if (in_array($table, $this->tenantTables(), true)) {
            return self::CATEGORY_TENANT;
        }
        if (array_key_exists($table, $this->dependentOnlyTables())) {
            return self::CATEGORY_DEPENDENT;
        }
        return self::CATEGORY_GLOBAL;
    }

    // ──────────────────────────────────────────────────────────────────────────
    //  School-scoped resolution
    // ──────────────────────────────────────────────────────────────────────────

    /**
     * Recursively resolve the parent-table primary keys that belong to a school,
     * walking FK chains until a tenant table (with `school_id`) is reached.
     */
    public function parentIdsRecursive(string $parentTable, int $schoolId): Collection
    {
        if (in_array($parentTable, $this->tenantTables(), true)) {
            return DB::table($parentTable)->where('school_id', $schoolId)->pluck('id');
        }

        $mapping = $this->dependentScope()[$parentTable] ?? null;
        if (!$mapping) {
            Log::warning("SchoolDataMap: cannot resolve parent chain for `{$parentTable}`");
            return collect();
        }

        $gpFkCol = array_key_first($mapping);
        $gpTable = $mapping[$gpFkCol];
        $gpIds = $this->parentIdsRecursive($gpTable, $schoolId);
        if ($gpIds->isEmpty()) {
            return collect();
        }

        return DB::table($parentTable)->whereIn($gpFkCol, $gpIds)->pluck('id');
    }

    /**
     * A query builder pre-filtered to a single school for a tenant or dependent table.
     *
     * @throws \InvalidArgumentException if the table is not school-scopable.
     */
    public function scopedQuery(string $table, int $schoolId): Builder
    {
        if (in_array($table, $this->tenantTables(), true)) {
            return DB::table($table)->where('school_id', $schoolId);
        }

        $mapping = $this->dependentOnlyTables()[$table] ?? null;
        if ($mapping) {
            $fkColumn = array_key_first($mapping);
            $parentTable = $mapping[$fkColumn];
            $parentIds = $this->parentIdsRecursive($parentTable, $schoolId);

            // whereIn on an empty set must yield zero rows (not all rows).
            return DB::table($table)->whereIn($fkColumn, $parentIds->all() ?: [0]);
        }

        throw new \InvalidArgumentException("Table `{$table}` is not school-scopable.");
    }

    /**
     * Scoped row count per table for a school.
     *
     * @param  bool  $includeDependent  also count dependent tables (extra FK-resolution queries).
     * @return array<string, int> table => row count (only tables with > 0 rows are included)
     */
    public function rowCounts(int $schoolId, bool $includeDependent = true): array
    {
        $counts = [];

        foreach ($this->tenantTables() as $table) {
            $n = DB::table($table)->where('school_id', $schoolId)->count();
            if ($n > 0) {
                $counts[$table] = $n;
            }
        }

        if ($includeDependent) {
            foreach (array_keys($this->dependentOnlyTables()) as $table) {
                try {
                    $n = $this->scopedQuery($table, $schoolId)->count();
                    if ($n > 0) {
                        $counts[$table] = $n;
                    }
                } catch (\Exception $e) {
                    // Table may be missing or unscopable in this schema — skip silently.
                }
            }
        }

        return $counts;
    }

    /**
     * Walk every `*_id` column in tenant tables and collect the specific global
     * (BelongsTo parent) rows that the school's data references.
     *
     * @return array<string, int[]> parentTable => referenced ids
     */
    public function collectBelongsToParents(int $schoolId): array
    {
        $formalFks = [];
        foreach (DB::select("
            SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME IS NOT NULL
        ", [$this->dbName]) as $fk) {
            $formalFks[$fk->TABLE_NAME][$fk->COLUMN_NAME] = $fk->REFERENCED_TABLE_NAME;
        }

        $allTablesFlip = collect($this->allTableNames())->flip()->all();
        $tenantTables = $this->tenantTables();
        $dependentScope = $this->dependentScope();
        $parents = [];

        foreach ($tenantTables as $tenantTable) {
            foreach (array_keys($this->tableColumns($tenantTable)) as $col) {
                if (!str_ends_with($col, '_id') || $col === 'school_id') continue;

                $refTable = $this->resolveRefTable($col, $tenantTable, $formalFks, $allTablesFlip);
                if (!$refTable) continue;
                if (in_array($refTable, $tenantTables, true)) continue;
                if ($refTable === 'schools') continue;
                if (isset($dependentScope[$refTable])) continue;

                $ids = DB::table($tenantTable)
                    ->where('school_id', $schoolId)
                    ->whereNotNull($col)
                    ->distinct()
                    ->pluck($col)
                    ->filter()
                    ->map(fn ($v) => (int) $v)
                    ->all();

                foreach ($ids as $id) {
                    $parents[$refTable][$id] = true;
                }
            }
        }

        return array_map(fn ($idMap) => array_keys($idMap), $parents);
    }

    /**
     * Resolve the table an `*_id` column points to, using formal FKs first, then
     * name-override and pluralisation heuristics.
     */
    public function resolveRefTable(string $col, string $fromTable, array $formalFks, array $allTablesFlip): ?string
    {
        if (isset($formalFks[$fromTable][$col])) return $formalFks[$fromTable][$col];
        if (isset(self::FK_NAME_OVERRIDES[$col])) return self::FK_NAME_OVERRIDES[$col];

        $base = substr($col, 0, -3);
        foreach ([$base . 's', $base . 'es', $base] as $candidate) {
            if (isset($allTablesFlip[$candidate])) return $candidate;
        }
        return null;
    }
}

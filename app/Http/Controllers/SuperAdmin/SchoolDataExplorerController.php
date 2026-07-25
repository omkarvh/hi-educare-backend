<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\Tenancy\SchoolDataMap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Per-school Data Explorer (read-only — P1).
 *
 * Lets a root superadmin browse one school's data in the shared multi-tenant DB:
 * a categorised dashboard of tables with scoped row counts, paginated table browsing,
 * and a record detail view with foreign-key labels and child relations.
 *
 * Every read is forced through {@see SchoolDataMap::scopedQuery()} so it is structurally
 * impossible to surface another school's rows. Only TENANT and DEPENDENT tables are
 * reachable; global/framework tables return 404.
 */
class SchoolDataExplorerController extends Controller
{
    /** Per-table display-column preference for human-readable labels. */
    private const LABEL_COLUMNS = [
        'name', 'title', 'full_name', 'label', 'subject_name', 'class_name',
        'admission_no', 'invoice_no', 'receipt_no', 'challan_no', 'code',
        'email', 'username', 'first_name',
    ];

    /** Cache key for a school's scoped row counts (drives the dashboard + nav sidebar). */
    public static function countsCacheKey(int $schoolId): string
    {
        return 'dx_counts_' . $schoolId;
    }

    /** Scoped row counts, memoised briefly so the nav sidebar is cheap on every page. */
    private function cachedCounts(School $school, SchoolDataMap $map): array
    {
        return Cache::remember(self::countsCacheKey($school->id), 60, fn () => $map->rowCounts($school->id));
    }

    /** Shape the counts into a sorted, categorised list for the dashboard + nav. */
    private function tableList(array $counts, SchoolDataMap $map): array
    {
        arsort($counts);
        $tenant = $map->tenantTables();
        $tables = [];
        foreach ($counts as $table => $rows) {
            $tables[] = [
                'table'    => $table,
                'category' => in_array($table, $tenant, true)
                    ? SchoolDataMap::CATEGORY_TENANT
                    : SchoolDataMap::CATEGORY_DEPENDENT,
                'rows'     => $rows,
            ];
        }
        return $tables;
    }

    /** Dashboard: categorised tables with scoped row counts. */
    public function index(School $school, SchoolDataMap $map)
    {
        $counts = $this->cachedCounts($school, $map);
        $tables = $this->tableList($counts, $map);

        $summary = [
            'tables_with_data' => count($tables),
            'total_rows'       => array_sum($counts),
            'tenant_total'     => count($map->tenantTables()),
            'dependent_total'  => count($map->dependentOnlyTables()),
        ];

        return view('superadmin.schools.explorer.index', compact('school', 'tables', 'summary'));
    }

    /** Paginated browse of one table, scoped to the school. */
    public function table(School $school, string $table, Request $request, SchoolDataMap $map)
    {
        $category = $this->assertScopable($map, $table);

        $columns = array_keys($map->tableColumns($table));
        $query = $map->scopedQuery($table, $school->id);

        // Optional child drill-down: ?fk=<column>&val=<id>
        $fk = $request->query('fk');
        $val = $request->query('val');
        $filterLabel = null;
        if ($fk && in_array($fk, $columns, true) && $val !== null) {
            $query->where($fk, $val);
            $filterLabel = "{$fk} = {$val}";
        }

        // Optional keyword search across text columns.
        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $textColumns = $this->textColumns($map->tableColumns($table));
            $query->where(function ($w) use ($textColumns, $q) {
                foreach ($textColumns as $col) {
                    $w->orWhere($col, 'like', "%{$q}%");
                }
            });
        }

        // Sorting — validated against real columns.
        $sort = $request->query('sort');
        if (!in_array($sort, $columns, true)) {
            $sort = in_array('id', $columns, true) ? 'id' : ($columns[0] ?? null);
        }
        $dir = strtolower($request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        if ($sort) {
            $query->orderBy($sort, $dir);
        }

        $perPage = (int) $request->query('per', 50);
        $perPage = in_array($perPage, [25, 50, 100, 200], true) ? $perPage : 50;
        $rows = $query->paginate($perPage)->withQueryString();

        // Resolve FK labels for the visible page (batched, one query per FK column).
        $fkLabels = $this->fkLabelsForPage($map, $table, $rows->items(), $columns);

        $navTables = $this->tableList($this->cachedCounts($school, $map), $map);

        return view('superadmin.schools.explorer.table', compact(
            'school', 'table', 'category', 'columns', 'rows', 'sort', 'dir', 'q', 'filterLabel', 'fkLabels', 'navTables', 'perPage'
        ));
    }

    /** Single-record detail with resolved FK labels and child relations. */
    public function record(School $school, string $table, $id, SchoolDataMap $map)
    {
        $this->assertScopable($map, $table);

        $columns = array_keys($map->tableColumns($table));
        if (!in_array('id', $columns, true)) {
            // Pivot/dependent tables without a primary key — browse instead.
            return redirect()->route('superadmin.schools.explorer.table', [$school->id, $table]);
        }

        $row = $map->scopedQuery($table, $school->id)->where('id', $id)->first();
        if (!$row) {
            abort(404);
        }
        $row = (array) $row;

        // Outgoing FK fields → human labels.
        $outgoing = [];
        foreach ($map->outgoingReferences($table) as $col => $refTable) {
            if (!array_key_exists($col, $row) || $row[$col] === null) {
                continue;
            }
            $outgoing[$col] = [
                'ref_table'  => $refTable,
                'value'      => $row[$col],
                'label'      => $this->labelFor($map, $refTable, $row[$col]),
                'scopable'   => in_array($map->categoryOf($refTable), [
                    SchoolDataMap::CATEGORY_TENANT, SchoolDataMap::CATEGORY_DEPENDENT,
                ], true),
            ];
        }

        // Incoming child relations (scoped) with counts.
        $children = [];
        foreach ($map->incomingReferences($table) as $ref) {
            $childTable = $ref['table'];
            $childCol = $ref['column'];
            if ($childTable === $table && $childCol === 'id') {
                continue;
            }
            if (!in_array($map->categoryOf($childTable), [
                SchoolDataMap::CATEGORY_TENANT, SchoolDataMap::CATEGORY_DEPENDENT,
            ], true)) {
                continue;
            }
            try {
                $count = $map->scopedQuery($childTable, $school->id)->where($childCol, $id)->count();
            } catch (\Throwable $e) {
                continue;
            }
            if ($count > 0) {
                $children[] = ['table' => $childTable, 'column' => $childCol, 'count' => $count];
            }
        }
        usort($children, fn ($a, $b) => $b['count'] <=> $a['count']);

        $navTables = $this->tableList($this->cachedCounts($school, $map), $map);

        return view('superadmin.schools.explorer.record', compact(
            'school', 'table', 'row', 'columns', 'outgoing', 'children', 'navTables'
        ));
    }

    /** Relational graph view (P2): a Cytoscape map of the school's tables and FK links. */
    public function graph(School $school)
    {
        return view('superadmin.schools.explorer.graph', compact('school'));
    }

    /**
     * JSON for the schema graph: nodes = tables that hold data for the school (sized by
     * row count), edges = foreign-key links between those tables. Tables with no scoped
     * data (and global/framework tables) are omitted so the graph stays relevant.
     */
    public function graphData(School $school, SchoolDataMap $map)
    {
        $counts = $map->rowCounts($school->id);
        $tenant = $map->tenantTables();

        $nodes = [];
        foreach ($counts as $table => $rows) {
            $nodes[$table] = ['data' => [
                'id'       => $table,
                'label'    => $table,
                'rows'     => $rows,
                'category' => in_array($table, $tenant, true)
                    ? SchoolDataMap::CATEGORY_TENANT
                    : SchoolDataMap::CATEGORY_DEPENDENT,
            ]];
        }

        $edges = [];
        $seen = [];
        foreach ($map->foreignKeyMap() as $child => $links) {
            if (!isset($nodes[$child])) {
                continue;
            }
            foreach ($links as $col => $ref) {
                // Skip the universal school_id->schools link and any edge whose endpoint
                // has no scoped data (keeps the graph to relationships that matter here).
                if ($col === 'school_id' || $child === $ref || !isset($nodes[$ref])) {
                    continue;
                }
                $key = $child . '>' . $ref . ':' . $col;
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;
                $edges[] = ['data' => [
                    'id'     => 'e' . count($edges),
                    'source' => $child,
                    'target' => $ref,
                    'label'  => $col,
                ]];
            }
        }

        return response()->json([
            'nodes' => array_values($nodes),
            'edges' => $edges,
        ]);
    }

    // ──────────────────────────────────────────────────────────────────────────

    /** Reject tables that are not school-scopable (global/framework/non-existent). */
    private function assertScopable(SchoolDataMap $map, string $table): string
    {
        $category = $map->categoryOf($table);
        if (!in_array($category, [SchoolDataMap::CATEGORY_TENANT, SchoolDataMap::CATEGORY_DEPENDENT], true)) {
            abort(404, 'Table is not part of this school\'s scoped data.');
        }
        return $category;
    }

    /** Char/text columns of a table, for keyword search. */
    private function textColumns(array $columnTypes): array
    {
        $out = [];
        foreach ($columnTypes as $col => $type) {
            if (str_contains($type, 'char') || str_contains($type, 'text')) {
                $out[] = $col;
            }
        }
        return $out;
    }

    /**
     * Batch-resolve FK labels for every FK column across a page of rows.
     *
     * @return array<string, array<int|string, string>> fkColumn => [id => label]
     */
    private function fkLabelsForPage(SchoolDataMap $map, string $table, array $items, array $columns): array
    {
        $refs = $map->outgoingReferences($table);
        $labels = [];

        foreach ($refs as $col => $refTable) {
            if (!in_array($col, $columns, true)) {
                continue;
            }
            $ids = [];
            foreach ($items as $item) {
                $v = ((array) $item)[$col] ?? null;
                if ($v !== null) {
                    $ids[$v] = true;
                }
            }
            if (empty($ids)) {
                continue;
            }
            $labels[$col] = $this->labelsForIds($map, $refTable, array_keys($ids));
        }

        return $labels;
    }

    /**
     * Pick a display column for a table.
     * Returns 'first_name' specially so the caller can append last_name.
     */
    private function displayColumn(SchoolDataMap $map, string $table): ?string
    {
        $columns = $map->tableColumns($table);
        foreach (self::LABEL_COLUMNS as $candidate) {
            if (isset($columns[$candidate])) {
                return $candidate;
            }
        }
        return null;
    }

    /** Resolve a human label for a single referenced row. */
    private function labelFor(SchoolDataMap $map, string $table, $id): string
    {
        $resolved = $this->labelsForIds($map, $table, [$id]);
        return $resolved[$id] ?? ('#' . $id);
    }

    /**
     * Batch-resolve labels for a set of ids in a referenced table.
     *
     * @return array<int|string, string> id => label
     */
    private function labelsForIds(SchoolDataMap $map, string $table, array $ids): array
    {
        $columns = $map->tableColumns($table);
        if (empty($columns) || !isset($columns['id'])) {
            return [];
        }

        $display = $this->displayColumn($map, $table);
        $hasLastName = isset($columns['last_name']);

        $select = ['id'];
        if ($display) {
            $select[] = $display;
        }
        if ($display === 'first_name' && $hasLastName) {
            $select[] = 'last_name';
        }

        try {
            $records = \Illuminate\Support\Facades\DB::table($table)
                ->whereIn('id', $ids)
                ->get($select);
        } catch (\Throwable $e) {
            return [];
        }

        $out = [];
        foreach ($records as $rec) {
            $rec = (array) $rec;
            if ($display === 'first_name' && $hasLastName) {
                $label = trim(($rec['first_name'] ?? '') . ' ' . ($rec['last_name'] ?? ''));
            } elseif ($display) {
                $label = (string) ($rec[$display] ?? '');
            } else {
                $label = '';
            }
            $out[$rec['id']] = $label !== '' ? $label : ('#' . $rec['id']);
        }
        return $out;
    }
}

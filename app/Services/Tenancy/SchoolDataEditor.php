<?php

namespace App\Services\Tenancy;

use App\Models\SchoolDataEdit;
use Illuminate\Support\Facades\DB;

/**
 * Guard-railed write layer for the per-school Data Explorer (P3).
 *
 * Builds a validated "plan" for every update / insert / delete (so the UI can show a
 * diff and require confirmation) and commits it inside a transaction, writing an audit
 * row to `school_data_edits`. Every guarantee that keeps one school's edits from
 * touching another lives here:
 *
 *   - the target row is re-resolved through {@see SchoolDataMap::scopedQuery()} every time;
 *   - `school_id` and `id` are immutable;
 *   - changed/added foreign keys must reference a row that exists AND (for scopable
 *     tables) belongs to the same school;
 *   - values are type/length/nullability checked against live column metadata.
 *
 * Only TENANT and DEPENDENT tables are editable; callers must gate that upstream.
 */
class SchoolDataEditor
{
    /** Columns the editor will never change. */
    public const PROTECTED_COLUMNS = ['id'];

    public function __construct(private SchoolDataMap $map)
    {
    }

    /** Current scoped row as an array, or null if not found / not in this school. */
    public function findRow(string $table, $id, int $schoolId): ?array
    {
        $row = $this->map->scopedQuery($table, $schoolId)->where('id', $id)->first();
        return $row ? (array) $row : null;
    }

    // ── UPDATE ──────────────────────────────────────────────────────────────

    /**
     * @return array{before:?array,after:array,changed:array<string,array{from:mixed,to:mixed}>,errors:string[]}
     */
    public function planUpdate(string $table, $id, int $schoolId, array $input): array
    {
        $before = $this->findRow($table, $id, $schoolId);
        if (!$before) {
            return ['before' => null, 'after' => [], 'changed' => [], 'errors' => ['Row not found in this school.']];
        }

        $cols = $this->map->columnsDetailed($table);
        $errors = [];
        $after = $before;
        $changed = [];

        foreach ($input as $col => $val) {
            if (!isset($cols[$col]) || in_array($col, self::PROTECTED_COLUMNS, true)) {
                continue;
            }
            if ($col === 'school_id') {
                if ((string) $val !== (string) $schoolId) {
                    $errors[] = 'school_id is immutable and cannot be changed.';
                }
                continue;
            }

            $norm = $this->normalize($val, $cols[$col]);
            if ($err = $this->validateValue($col, $norm, $cols[$col])) {
                $errors[] = $err;
                continue;
            }

            if ((string) ($before[$col] ?? null) !== (string) ($norm ?? null)) {
                $after[$col] = $norm;
                $changed[$col] = ['from' => $before[$col] ?? null, 'to' => $norm];
            }
        }

        foreach ($changed as $col => $ch) {
            if ($err = $this->validateForeignKey($table, $col, $ch['to'], $schoolId)) {
                $errors[] = $err;
            }
        }

        return compact('before', 'after', 'changed', 'errors');
    }

    public function commitUpdate(string $table, $id, int $schoolId, array $input, string $reason): SchoolDataEdit
    {
        $plan = $this->planUpdate($table, $id, $schoolId, $input);
        if (!empty($plan['errors'])) {
            throw new \RuntimeException(implode(' ', $plan['errors']));
        }
        if (empty($plan['changed'])) {
            throw new \RuntimeException('No changes to apply.');
        }

        $updateData = [];
        foreach ($plan['changed'] as $col => $ch) {
            $updateData[$col] = $ch['to'];
        }
        if (isset($this->map->columnsDetailed($table)['updated_at']) && !isset($updateData['updated_at'])) {
            $updateData['updated_at'] = now();
        }

        return DB::transaction(function () use ($table, $id, $schoolId, $updateData, $plan, $reason) {
            $affected = $this->map->scopedQuery($table, $schoolId)->where('id', $id)->update($updateData);
            if ($affected === 0) {
                throw new \RuntimeException('Row no longer matches this school — aborted.');
            }
            return $this->log($schoolId, $table, $id, 'update', $plan['before'], $plan['after'], array_keys($plan['changed']), $reason);
        });
    }

    // ── INSERT ──────────────────────────────────────────────────────────────

    /**
     * @return array{after:array,errors:string[]}
     */
    public function planInsert(string $table, int $schoolId, array $input): array
    {
        $cols = $this->map->columnsDetailed($table);
        $isTenant = in_array($table, $this->map->tenantTables(), true);
        $errors = [];
        $after = [];

        foreach ($cols as $col => $meta) {
            if (in_array($col, self::PROTECTED_COLUMNS, true)) {
                continue; // auto id
            }
            if ($col === 'school_id' && $isTenant) {
                $after[$col] = $schoolId; // forced
                continue;
            }

            $raw = $input[$col] ?? null;
            $norm = $this->normalize($raw, $meta);

            // Required = NOT NULL, no default, not auto-increment, and not provided.
            $isAuto = str_contains($meta['extra'], 'auto_increment');
            if ($norm === null && !$meta['null'] && $meta['default'] === null && !$isAuto
                && !($col === 'school_id' && $isTenant)) {
                $errors[] = "`{$col}` is required.";
                continue;
            }
            if ($norm === null && $isAuto) {
                continue; // let the DB assign
            }
            if ($err = $this->validateValue($col, $norm, $meta)) {
                $errors[] = $err;
                continue;
            }
            $after[$col] = $norm;
        }

        foreach ($after as $col => $val) {
            if ($col === 'school_id') {
                continue;
            }
            if ($err = $this->validateForeignKey($table, $col, $val, $schoolId)) {
                $errors[] = $err;
            }
        }

        // Dependent tables have no school_id — at least one FK must tie the new row to
        // this school, or it would be unscoped/orphaned.
        if (!$isTenant && empty($errors)) {
            $mapping = $this->map->dependentOnlyTables()[$table] ?? null;
            if ($mapping) {
                $fkCol = array_key_first($mapping);
                if (($after[$fkCol] ?? null) === null) {
                    $errors[] = "`{$fkCol}` is required to tie this row to the school.";
                }
            }
        }

        return ['after' => $after, 'errors' => $errors];
    }

    public function commitInsert(string $table, int $schoolId, array $input, string $reason): SchoolDataEdit
    {
        $plan = $this->planInsert($table, $schoolId, $input);
        if (!empty($plan['errors'])) {
            throw new \RuntimeException(implode(' ', $plan['errors']));
        }

        return DB::transaction(function () use ($table, $schoolId, $plan, $reason) {
            $newId = DB::table($table)->insertGetId($plan['after']);

            // Confirm the freshly-inserted row is actually within this school's scope.
            $inScope = $this->map->scopedQuery($table, $schoolId)->where('id', $newId)->exists();
            if (!$inScope) {
                throw new \RuntimeException('Inserted row is not within this school\'s scope — rolled back.');
            }

            $after = array_merge(['id' => $newId], $plan['after']);
            return $this->log($schoolId, $table, $newId, 'insert', null, $after, array_keys($plan['after']), $reason);
        });
    }

    // ── DELETE ──────────────────────────────────────────────────────────────

    /**
     * @return array{before:?array,errors:string[]}
     */
    public function planDelete(string $table, $id, int $schoolId): array
    {
        $before = $this->findRow($table, $id, $schoolId);
        if (!$before) {
            return ['before' => null, 'errors' => ['Row not found in this school.']];
        }
        return ['before' => $before, 'errors' => []];
    }

    public function commitDelete(string $table, $id, int $schoolId, string $reason): SchoolDataEdit
    {
        $plan = $this->planDelete($table, $id, $schoolId);
        if (!empty($plan['errors'])) {
            throw new \RuntimeException(implode(' ', $plan['errors']));
        }

        return DB::transaction(function () use ($table, $id, $schoolId, $plan, $reason) {
            $affected = $this->map->scopedQuery($table, $schoolId)->where('id', $id)->delete();
            if ($affected === 0) {
                throw new \RuntimeException('Row no longer matches this school — aborted.');
            }
            return $this->log($schoolId, $table, $id, 'delete', $plan['before'], null, array_keys($plan['before']), $reason);
        });
    }

    // ── Validation helpers ────────────────────────────────────────────────────

    /** Trim, and convert empty strings to null where the column allows it. */
    private function normalize($value, array $meta)
    {
        if ($value === null) {
            return null;
        }
        $value = is_string($value) ? trim($value) : $value;
        if ($value === '' && $meta['null']) {
            return null;
        }
        return $value;
    }

    /** Returns an error string if the value is invalid for the column, else null. */
    private function validateValue(string $col, $value, array $meta): ?string
    {
        $isRequired = !$meta['null'] && $meta['default'] === null && !str_contains($meta['extra'], 'auto_increment');

        if ($value === null) {
            return $isRequired ? "`{$col}` cannot be null." : null;
        }
        if ($value === '' && $isRequired) {
            return "`{$col}` is required.";
        }

        $type = strtolower($meta['type']);

        // Integer / decimal columns must be numeric.
        if (preg_match('/^(tinyint|smallint|mediumint|int|bigint)\b/', $type)) {
            if (!is_numeric($value) || (string) (int) $value !== (string) $value) {
                return "`{$col}` must be an integer.";
            }
        } elseif (preg_match('/^(decimal|numeric|float|double)\b/', $type)) {
            if (!is_numeric($value)) {
                return "`{$col}` must be a number.";
            }
        }

        // varchar/char length cap.
        if (preg_match('/^(varchar|char)\((\d+)\)/', $type, $m)) {
            if (mb_strlen((string) $value) > (int) $m[2]) {
                return "`{$col}` exceeds max length of {$m[2]}.";
            }
        }

        return null;
    }

    /**
     * For a changed/added FK column: the target must exist, and if the referenced table
     * is itself school-scopable, the target must belong to THIS school.
     */
    private function validateForeignKey(string $table, string $col, $value, int $schoolId): ?string
    {
        if ($value === null) {
            return null;
        }
        $refTable = $this->map->referencedTable($table, $col);
        if (!$refTable || $refTable === 'schools') {
            return null;
        }

        $exists = DB::table($refTable)->where('id', $value)->exists();
        if (!$exists) {
            return "`{$col}` references {$refTable} #{$value}, which does not exist.";
        }

        $refCategory = $this->map->categoryOf($refTable);
        if (in_array($refCategory, [SchoolDataMap::CATEGORY_TENANT, SchoolDataMap::CATEGORY_DEPENDENT], true)) {
            $inScope = $this->map->scopedQuery($refTable, $schoolId)->where('id', $value)->exists();
            if (!$inScope) {
                return "`{$col}` references {$refTable} #{$value}, which belongs to a different school.";
            }
        }

        return null;
    }

    private function log(int $schoolId, string $table, $pk, string $op, ?array $before, ?array $after, array $changed, string $reason): SchoolDataEdit
    {
        $request = request();
        return SchoolDataEdit::create([
            'school_id'       => $schoolId,
            'target_table'    => $table,
            'target_pk'       => (string) $pk,
            'operation'       => $op,
            'before'          => $before,
            'after'           => $after,
            'changed_columns' => $changed,
            'reason'          => $reason,
            'performed_by'    => optional($request->user())->id,
            'ip'              => $request->ip(),
            'user_agent'      => substr((string) $request->userAgent(), 0, 1000),
        ]);
    }
}

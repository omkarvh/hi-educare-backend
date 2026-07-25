<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CRITICAL DATA-LOSS FIX (v3.0.0-beta2-hotfix1).
 *
 * fee_deposits.student_fee_id and deposit_items.student_fee_item_id were
 * declared ON DELETE CASCADE. Deleting a student_fees row (e.g. via the
 * student edit form's fee-group sync) therefore hard-deleted every fee
 * receipt and its line items at the MySQL level — bypassing Eloquent
 * soft-deletes, observers and the audit trail.
 *
 * RESTRICT makes the database refuse to delete a fee assignment that has
 * money recorded against it: any code path that still tries gets a loud
 * constraint violation instead of silently erasing receipts. This also
 * protects the indirect vectors (deleting a fee_group or a student cascades
 * into student_fees, which is now itself restricted).
 *
 * SELF-HEALING BY DESIGN — this migration is applied to installations at
 * many different ages and states, so it never assumes a starting point.
 * For each constraint it inspects information_schema and decides:
 *
 *   already RESTRICT / NO ACTION  → skip, nothing to do
 *   CASCADE / SET NULL            → drop by its ACTUAL name, re-add RESTRICT
 *   no FK at all                  → add RESTRICT (only when data is clean)
 *   table or column missing       → skip (older/partial schema)
 *   non-MySQL driver              → skip (sqlite test suites)
 *
 * It never deletes a row, and re-running it is a no-op. A deployment that
 * was already fixed by hand will pass through without error.
 */
return new class extends Migration
{
    /**
     * The financial parent→child links that must never cascade.
     * child table, child column, parent table, parent column.
     */
    private array $constraints = [
        ['fee_deposits',  'student_fee_id',      'student_fees',      'id'],
        ['deposit_items', 'student_fee_item_id', 'student_fee_items', 'id'],
    ];

    public function up(): void
    {
        foreach ($this->constraints as [$table, $column, $parent, $parentColumn]) {
            $this->enforceRule($table, $column, $parent, $parentColumn, 'RESTRICT');
        }
    }

    /**
     * Deliberately restores CASCADE so the migration is truly reversible.
     * Rolling back re-arms the data-loss bug — only do so knowingly.
     */
    public function down(): void
    {
        foreach ($this->constraints as [$table, $column, $parent, $parentColumn]) {
            $this->enforceRule($table, $column, $parent, $parentColumn, 'CASCADE');
        }
    }

    /**
     * Bring one foreign key to the desired ON DELETE rule, whatever state it
     * is currently in. Silent no-op when the target is already satisfied or
     * when this schema has nothing to act on.
     */
    private function enforceRule(string $table, string $column, string $parent, string $parentColumn, string $rule): void
    {
        if (!$this->isMySql()) {
            $this->note("skipped ({$this->driver()} driver is not MySQL)");
            return;
        }

        if (!Schema::hasTable($table) || !Schema::hasTable($parent)) {
            $this->note("skipped: table {$table} or {$parent} does not exist on this installation");
            return;
        }

        if (!Schema::hasColumn($table, $column)) {
            $this->note("skipped: {$table}.{$column} does not exist on this installation");
            return;
        }

        $existing = $this->foreignKeyOn($table, $column, $parent);

        // Already where we want it — the common case on a re-run or on an
        // installation that received the fix earlier.
        if ($existing && strtoupper($existing->delete_rule) === $rule) {
            $this->note("{$table}.{$column} already ON DELETE {$rule} — nothing to do");
            return;
        }

        // NO ACTION is MySQL's synonym for RESTRICT; treat it as protected so
        // we don't churn constraints that are already safe.
        if ($existing && $rule === 'RESTRICT' && strtoupper($existing->delete_rule) === 'NO ACTION') {
            $this->note("{$table}.{$column} already ON DELETE NO ACTION (equivalent to RESTRICT) — nothing to do");
            return;
        }

        if ($existing) {
            // Drop by the name the database actually reports, not an assumed
            // one: hand-patched or legacy installs may differ from convention.
            DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$existing->constraint_name}`");
        } elseif ($orphans = $this->orphanCount($table, $column, $parent, $parentColumn)) {
            // No FK to replace, and the data would reject a new one. Adding it
            // would abort the migration for everyone, so report and move on —
            // the Fee Data Audit screen will keep showing this as unprotected.
            $this->note("SKIPPED: {$table} has {$orphans} row(s) pointing at a missing {$parent} record. "
                . "Clean these up, then re-run: php artisan migrate");
            return;
        }

        $name = "{$table}_{$column}_foreign";

        DB::statement(
            "ALTER TABLE `{$table}` ADD CONSTRAINT `{$name}` "
            . "FOREIGN KEY (`{$column}`) REFERENCES `{$parent}` (`{$parentColumn}`) ON DELETE {$rule}"
        );

        $this->note("{$table}.{$column} is now ON DELETE {$rule}"
            . ($existing ? " (was {$existing->delete_rule})" : ' (constraint was missing, added)'));
    }

    /**
     * The live FK on this column, with its real name and delete rule.
     */
    private function foreignKeyOn(string $table, string $column, string $parent): ?object
    {
        return DB::table('information_schema.key_column_usage as kcu')
            ->join('information_schema.referential_constraints as rc', function ($join) {
                $join->on('rc.constraint_name', '=', 'kcu.constraint_name')
                    ->on('rc.constraint_schema', '=', 'kcu.constraint_schema');
            })
            ->where('kcu.constraint_schema', DB::getDatabaseName())
            ->where('kcu.table_name', $table)
            ->where('kcu.column_name', $column)
            ->where('kcu.referenced_table_name', $parent)
            // Explicit lowercase aliases: information_schema column names come back
            // UPPERCASED on some MySQL builds, which would break ->delete_rule.
            ->selectRaw('kcu.constraint_name AS constraint_name, rc.delete_rule AS delete_rule')
            ->first();
    }

    /**
     * Child rows whose parent no longer exists — these would make ADD
     * CONSTRAINT fail with SQLSTATE 23000 (errno 1452).
     */
    private function orphanCount(string $table, string $column, string $parent, string $parentColumn): int
    {
        return (int) DB::table($table)
            ->whereNotNull($column)
            ->whereNotExists(fn($q) => $q->select(DB::raw(1))
                ->from($parent)
                ->whereColumn("{$parent}.{$parentColumn}", "{$table}.{$column}"))
            ->count();
    }

    private function isMySql(): bool
    {
        return in_array($this->driver(), ['mysql', 'mariadb'], true);
    }

    private function driver(): string
    {
        return (string) DB::connection()->getDriverName();
    }

    private function note(string $message): void
    {
        if (isset($this->output)) {
            $this->output->writeln("  <fg=gray>Fee receipt protection: {$message}</>");
        }
    }
};

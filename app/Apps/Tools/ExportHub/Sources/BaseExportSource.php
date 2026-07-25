<?php

declare(strict_types=1);

namespace App\Apps\Tools\ExportHub\Sources;

use App\Models\CustomField;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * BaseExportSource — self-describing contract for one exportable entity.
 *
 * A source declares its column groups, its filter schema, and its base
 * query; the builder UI, the preview, and the download pipeline all render
 * themselves from that declaration. Adding a new exportable entity to the
 * Export Hub = one subclass + one SourceRegistry line.
 */
abstract class BaseExportSource
{
    abstract public function key(): string;

    abstract public function label(): string;

    /** Font Awesome icon class for the dashboard card. */
    abstract public function icon(): string;

    abstract public function description(): string;

    /**
     * Static column groups, in display AND export order.
     *
     * @return array<string, array<int, array{key:string,label:string,sensitive?:bool,resolve?:callable}>>
     *         group label => list of column defs
     */
    abstract public function columnGroups(): array;

    /**
     * Declarative filters the builder renders. Each entry:
     * ['key','label','type'('select'|'radio'),'options'=>[['value','label','parent'?]],
     *  'default'?,'placeholder'?,'depends_on'?,'help'?]
     *
     * @return array<int, array<string, mixed>>
     */
    abstract public function filterSchema(): array;

    /**
     * School-scoped query with all filters applied and a stable ordering.
     */
    abstract public function baseQuery(array $filters): Builder;

    /**
     * 'student' | 'staff' | null — which custom_fields.belongs_to bucket to
     * append as a dynamic "Custom Fields" column group.
     */
    public function customFieldOwner(): ?string
    {
        return null;
    }

    /** Column keys pre-ticked when the builder opens. */
    public function defaultColumns(): array
    {
        return [];
    }

    /**
     * Shipped "smart bundles" — one-click column selections for common
     * jobs (contact list, government report, ID card data …).
     *
     * @return array<int, array{key:string,name:string,columns:array<int,string>}>
     */
    public function bundles(): array
    {
        return [];
    }

    /**
     * Called once before any rows are produced. Build id => name lookup maps
     * here so row resolvers never trigger per-row queries.
     */
    public function prepare(array $filters): void
    {
    }

    // ─────────────────────────────────────────────────────────────────────
    // Concrete helpers (shared by every source)
    // ─────────────────────────────────────────────────────────────────────

    /** Column groups including the dynamic Custom Fields group. */
    public function allColumnGroups(): array
    {
        $groups = $this->columnGroups();

        $custom = $this->customFieldColumns();
        if ($custom !== []) {
            $groups['Custom Fields'] = $custom;
        }

        return $groups;
    }

    /**
     * Flat map of every exportable column: key => def (with 'group' added),
     * in declared order. This order is also the export column order.
     *
     * @return array<string, array<string, mixed>>
     */
    public function allColumns(): array
    {
        $flat = [];
        foreach ($this->allColumnGroups() as $group => $cols) {
            foreach ($cols as $def) {
                $def['group'] = $group;
                $flat[$def['key']] = $def;
            }
        }

        return $flat;
    }

    /**
     * Resolve one cell to a scalar. $customValues is [custom_field_id => value]
     * for this row (only populated when custom-field columns are selected).
     */
    public function resolveCell(Model $row, array $def, array $customValues): string
    {
        if (isset($def['custom_field_id'])) {
            $value = $customValues[$def['custom_field_id']] ?? '';
        } elseif (isset($def['resolve'])) {
            $value = ($def['resolve'])($row);
        } else {
            $value = $row->getAttribute($def['key']);
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('d-m-Y');
        }
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        return $value === null ? '' : (string) $value;
    }

    /** Shorthand for a column definition. */
    protected function col(string $key, string $label, ?callable $resolve = null, bool $sensitive = false): array
    {
        $def = ['key' => $key, 'label' => $label];
        if ($resolve !== null) {
            $def['resolve'] = $resolve;
        }
        if ($sensitive) {
            $def['sensitive'] = true;
        }

        return $def;
    }

    /**
     * Dynamic columns from this school's custom_fields (school-scoped model).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function customFieldColumns(): array
    {
        $owner = $this->customFieldOwner();
        if ($owner === null) {
            return [];
        }

        return CustomField::where('belongs_to', $owner)
            ->orderBy('name')
            ->get()
            ->map(fn (CustomField $field) => [
                'key'             => 'cf_' . $field->id,
                'label'           => $field->name,
                'custom_field_id' => $field->id,
            ])
            ->all();
    }
}

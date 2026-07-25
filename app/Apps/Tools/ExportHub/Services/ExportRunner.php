<?php

declare(strict_types=1);

namespace App\Apps\Tools\ExportHub\Services;

use App\Apps\Tools\ExportHub\Sources\BaseExportSource;
use App\Models\CustomFieldValue;

/**
 * ExportRunner — turns (source + filters + selected columns) into rows.
 *
 * Full exports stream via cursor(); lookup maps are built once in
 * prepare() and custom-field values are bulk-loaded up front, so no
 * per-row queries ever run.
 */
class ExportRunner
{
    /**
     * Validate and order the requested column keys against the source's
     * declared order (declared order == export order).
     *
     * @return array<string, array<string, mixed>> key => def
     */
    public function selectColumns(BaseExportSource $source, array $requestedKeys): array
    {
        $requested = array_flip(array_map('strval', $requestedKeys));

        return array_filter(
            $source->allColumns(),
            fn (string $key) => isset($requested[$key]),
            ARRAY_FILTER_USE_KEY
        );
    }

    /** @param array<string, array<string, mixed>> $columns */
    public function headers(array $columns): array
    {
        return array_values(array_map(fn (array $def) => $def['label'], $columns));
    }

    /** @param array<string, array<string, mixed>> $columns */
    public function containsSensitive(array $columns): bool
    {
        foreach ($columns as $def) {
            if (!empty($def['sensitive'])) {
                return true;
            }
        }

        return false;
    }

    public function count(BaseExportSource $source, array $filters): int
    {
        $query = $source->baseQuery($filters);

        // Qualified key: the base query may join (e.g. student_session), so
        // a bare 'id' would be ambiguous.
        return $query->count($query->getModel()->getQualifiedKeyName());
    }

    /**
     * Produce resolved rows. $limit materializes only the first N rows
     * (preview); null streams the full result set.
     *
     * @param array<string, array<string, mixed>> $columns
     * @return \Generator<int, array<int, string>>
     */
    public function rows(BaseExportSource $source, array $filters, array $columns, ?int $limit = null): \Generator
    {
        $source->prepare($filters);

        $customFieldIds = array_values(array_filter(array_map(
            fn (array $def) => $def['custom_field_id'] ?? null,
            $columns
        )));

        $query = $source->baseQuery($filters);

        if ($limit !== null) {
            $models = $query->limit($limit)->get();
            $customMap = $this->customValueMap($customFieldIds, $models->modelKeys());

            foreach ($models as $model) {
                yield $this->resolveRow($source, $model, $columns, $customMap);
            }

            return;
        }

        // Full export: bulk-load every custom value for the selected fields
        // once (fields are school-scoped via custom_fields, so this is
        // tenant-safe), then stream models one at a time.
        $customMap = $this->customValueMap($customFieldIds, null);

        foreach ($query->cursor() as $model) {
            yield $this->resolveRow($source, $model, $columns, $customMap);
        }
    }

    private function resolveRow(BaseExportSource $source, $model, array $columns, array $customMap): array
    {
        $rowCustom = $customMap[$model->getKey()] ?? [];

        $cells = [];
        foreach ($columns as $def) {
            $cells[] = $source->resolveCell($model, $def, $rowCustom);
        }

        return $cells;
    }

    /**
     * [record_id => [custom_field_id => value]] for the selected fields.
     * CustomFieldValue has no school scope — always constrain through the
     * (school-scoped) custom_fields ids passed in.
     */
    private function customValueMap(array $customFieldIds, ?array $recordIds): array
    {
        if ($customFieldIds === []) {
            return [];
        }

        $query = CustomFieldValue::whereIn('custom_field_id', $customFieldIds);

        if ($recordIds !== null) {
            if ($recordIds === []) {
                return [];
            }
            $query->whereIn('record_id', $recordIds);
        }

        $map = [];
        foreach ($query->get(['record_id', 'custom_field_id', 'value']) as $value) {
            $map[$value->record_id][$value->custom_field_id] = $value->value;
        }

        return $map;
    }
}

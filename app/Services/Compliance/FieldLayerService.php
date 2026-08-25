<?php

namespace App\Services\Compliance;

use App\Models\ComplianceFieldValue;
use App\Models\School;
use App\Models\SchoolFieldOverride;
use App\Models\SchoolPackInstall;
use App\Services\Compliance\Packs\BasePack;
use App\Services\Compliance\Packs\FieldDefinition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * The unified field layer. Given a school and an owner type (student|staff|
 * school), it resolves the ACTIVE compliance fields by merging:
 *
 *   1. field definitions from every installed Compliance Pack (code)
 *   2. per-school overrides (school_field_overrides): show/hide/require/relabel
 *
 * It also decides which EXISTING core columns (caste, is_bpl, aadhaar, …) are
 * visible, from the primary pack's coreFieldToggles() plus the same overrides —
 * this is what lets an international school hide India-only columns and any
 * school trim fields it does not want.
 *
 * Definitions are code; activation is data. Nothing here writes field values —
 * value read/write into student/staff forms lands in Phase 3 via storage binding.
 */
class FieldLayerService
{
    /**
     * Request-scoped memo of resolved field sets, keyed school|appliesTo|hidden.
     * Bulk screens (the data grid, CSV import, completeness lists) resolve the
     * same field set once per row otherwise — two queries each, so a 100-row
     * grid save cost ~200 avoidable queries. Cleared on any mutation below.
     *
     * @var array<string, Collection>
     */
    private array $fieldMemo = [];

    /** @var array<int, array<string, BasePack>> */
    private array $packMemo = [];

    public function __construct(private PackRegistry $registry)
    {
    }

    /** Drop memoised field resolution (after installs/uninstalls/overrides). */
    public function flushMemo(): void
    {
        $this->fieldMemo = [];
        $this->packMemo = [];
    }

    /**
     * The packs a school has installed, as BasePack instances (unknown/removed
     * pack keys are skipped).
     *
     * @return BasePack[]
     */
    public function installedPacks(School $school): array
    {
        if (isset($this->packMemo[$school->id])) {
            return $this->packMemo[$school->id];
        }

        $keys = SchoolPackInstall::where('school_id', $school->id)->pluck('pack_key')->all();
        $packs = [];
        foreach ($keys as $key) {
            if ($pack = $this->registry->find($key)) {
                $packs[$key] = $pack;
            }
        }
        return $this->packMemo[$school->id] = $packs;
    }

    public function isInstalled(School $school, string $packKey): bool
    {
        return SchoolPackInstall::where('school_id', $school->id)
            ->where('pack_key', $packKey)->exists();
    }

    /**
     * The primary pack (whose coreFieldToggles win). Falls back to the first
     * installed pack, then null.
     */
    public function primaryPack(School $school): ?BasePack
    {
        $primary = SchoolPackInstall::where('school_id', $school->id)
            ->where('is_primary', true)->value('pack_key');

        if ($primary && ($pack = $this->registry->find($primary))) {
            return $pack;
        }

        $packs = $this->installedPacks($school);
        return $packs ? reset($packs) : null;
    }

    /**
     * Resolve active pack fields for an owner type, with overrides applied.
     * Returns plain arrays (ready for Blade) keyed 0..n, grouped-friendly.
     *
     * Each row: key, label, applies_to, type, group, storage, column, options,
     *           validation, sensitive, required, visible, source (pack_key).
     *
     * @return Collection<int, array>
     */
    public function activeFields(School $school, string $appliesTo, bool $includeHidden = false): Collection
    {
        $memoKey = $school->id . '|' . $appliesTo . '|' . ($includeHidden ? '1' : '0');
        if (isset($this->fieldMemo[$memoKey])) {
            return $this->fieldMemo[$memoKey];
        }

        $overrides = $this->overrideMap($school, $appliesTo);
        $seen = [];
        $rows = [];

        foreach ($this->installedPacks($school) as $packKey => $pack) {
            foreach ($pack->fieldsFor($appliesTo) as $field) {
                if (isset($seen[$field->key])) {
                    continue; // first pack to declare a key wins
                }
                $seen[$field->key] = true;

                $ov = $overrides[$field->key] ?? null;
                $visible  = $ov && $ov->visible !== null ? $ov->visible : true;
                $required = $ov && $ov->required !== null ? $ov->required : $field->requiredByDefault;
                $label    = $ov && $ov->label_override ? $ov->label_override : $field->label;

                if (!$visible && !$includeHidden) {
                    continue;
                }

                $rows[] = [
                    'key'        => $field->key,
                    'label'      => $label,
                    // The pack's own label and the school's override are kept
                    // SEPARATE from the resolved 'label' so the Field Settings
                    // editor can render the override as the input value and the
                    // pack default as the placeholder. Collapsing them made the
                    // editor re-post an empty label and wipe the override.
                    'default_label'  => $field->label,
                    'label_override' => $ov->label_override ?? null,
                    'applies_to' => $field->appliesTo,
                    'type'       => $field->type,
                    'group'      => $field->group,
                    'storage'    => $field->storage,
                    'column'     => $field->column,
                    'options'    => $field->options,
                    'validation' => $field->validation,
                    'sensitive'  => $field->sensitive,
                    'help'       => $field->help,
                    'required'   => $required,
                    'visible'    => $visible,
                    'source'     => $packKey,
                ];
            }
        }

        return $this->fieldMemo[$memoKey] = collect($rows);
    }

    /** Active fields grouped by their UI group heading. @return Collection<string, Collection> */
    public function activeFieldsGrouped(School $school, string $appliesTo, bool $includeHidden = false): Collection
    {
        return $this->activeFields($school, $appliesTo, $includeHidden)->groupBy('group');
    }

    /**
     * Which existing core columns are visible for this owner type. Merges the
     * primary pack's coreFieldToggles() (then any other installed pack's) as the
     * default, overlaid with per-school overrides.
     *
     * @return array<string, bool> column_name => visible
     */
    public function coreColumnVisibility(School $school, string $appliesTo): array
    {
        $toggles = [];

        // Non-primary packs first, primary last so it wins on conflict.
        $primary = $this->primaryPack($school);
        foreach ($this->installedPacks($school) as $pack) {
            if ($primary && $pack->key() === $primary->key()) {
                continue;
            }
            $toggles = array_merge($toggles, $pack->coreFieldToggles());
        }
        if ($primary) {
            $toggles = array_merge($toggles, $primary->coreFieldToggles());
        }

        // Per-school overrides win over everything.
        foreach ($this->overrideMap($school, $appliesTo) as $key => $ov) {
            if ($ov->visible !== null && array_key_exists($key, $toggles)) {
                $toggles[$key] = $ov->visible;
            }
        }

        return $toggles;
    }

    /** True if a given core column should be shown (defaults to visible when no pack governs it). */
    public function isCoreColumnVisible(School $school, string $appliesTo, string $column): bool
    {
        $map = $this->coreColumnVisibility($school, $appliesTo);
        return $map[$column] ?? true;
    }

    // ---------------------------------------------------------------------
    // Value binding (student / staff records) — column ↔ EAV
    // ---------------------------------------------------------------------

    /**
     * Read every active field's value for one record through the storage binding.
     * Column fields come off the model; custom fields from compliance_field_values.
     *
     * @return array<string, mixed> field key => value
     */
    public function valuesForRecord(School $school, string $appliesTo, Model $record, bool $includeHidden = true): array
    {
        $custom = ComplianceFieldValue::where('school_id', $school->id)
            ->where('applies_to', $appliesTo)
            ->where('record_id', $record->getKey())
            ->pluck('value', 'field_key')->all();

        $out = [];
        foreach ($this->activeFields($school, $appliesTo, $includeHidden) as $f) {
            $out[$f['key']] = $f['storage'] === FieldDefinition::STORAGE_COLUMN
                ? $record->getAttribute($f['column'])
                : ($custom[$f['key']] ?? null);
        }
        return $out;
    }

    /**
     * Persist submitted values for one record through the binding. Only keys that
     * map to a currently-active field are written (guards against arbitrary
     * columns). Empty values clear the field. Returns the number of fields saved.
     */
    public function saveRecordValues(School $school, string $appliesTo, Model $record, array $values): int
    {
        $active = $this->activeFields($school, $appliesTo, includeHidden: true)->keyBy('key');
        $touchedColumn = false;
        $saved = 0;

        foreach ($values as $key => $value) {
            $field = $active->get($key);
            if (!$field) {
                continue;
            }
            $clean = ($value === '' || $value === null) ? null : $value;

            if ($field['storage'] === FieldDefinition::STORAGE_COLUMN) {
                $record->setAttribute($field['column'], $clean);
                $touchedColumn = true;
            } elseif ($clean === null) {
                ComplianceFieldValue::where('school_id', $school->id)
                    ->where('applies_to', $appliesTo)
                    ->where('record_id', $record->getKey())
                    ->where('field_key', $key)->delete();
            } else {
                ComplianceFieldValue::updateOrCreate(
                    ['school_id' => $school->id, 'applies_to' => $appliesTo, 'record_id' => $record->getKey(), 'field_key' => $key],
                    ['value' => is_array($clean) ? json_encode($clean) : (string) $clean]
                );
            }
            $saved++;
        }

        if ($touchedColumn) {
            $record->save();
        }

        return $saved;
    }

    /**
     * Persist values for MANY records in one pass — the bulk grid and CSV import
     * path. Doing this row-by-row through saveRecordValues() issues a model save
     * plus an EAV upsert per field per record; here the EAV writes are batched
     * into a single upsert/delete and only genuinely changed models are saved.
     *
     * @param array<int|string, array<string, mixed>> $rows recordId => (fieldKey => value)
     * @param Collection<int, Model> $records keyed by id
     * @return array{records:int, fields:int} how many records/fields actually changed
     */
    public function saveRecordsBulk(School $school, string $appliesTo, array $rows, Collection $records): array
    {
        $active = $this->activeFields($school, $appliesTo, includeHidden: true)->keyBy('key');
        if ($active->isEmpty() || empty($rows)) {
            return ['records' => 0, 'fields' => 0];
        }

        $existing = $this->bulkCustomValues($school, $appliesTo, array_map('intval', array_keys($rows)));

        $upserts = [];
        $deletes = [];      // [recordId => [fieldKey, ...]]
        $touchedRecords = [];
        $changedFields = 0;
        $now = now();

        foreach ($rows as $recordId => $values) {
            $recordId = (int) $recordId;
            $record = $records->get($recordId);
            if (!$record || !is_array($values)) {
                continue; // unknown/out-of-scope id — never trust the posted key
            }

            foreach ($values as $key => $value) {
                $field = $active->get($key);
                if (!$field) {
                    continue; // not an active field — guards arbitrary column writes
                }

                $clean = ($value === '' || $value === null) ? null : $value;
                if (is_array($clean)) {
                    $clean = json_encode($clean);
                } elseif ($clean !== null) {
                    $clean = (string) $clean;
                }

                if ($field['storage'] === FieldDefinition::STORAGE_COLUMN) {
                    $current = $record->getAttribute($field['column']);
                    if ((string) $current === (string) $clean) {
                        continue;
                    }
                    $record->setAttribute($field['column'], $clean);
                    $touchedRecords[$recordId] = $record;
                    $changedFields++;
                    continue;
                }

                $current = $existing[$recordId][$key] ?? null;
                if ((string) $current === (string) $clean) {
                    continue;
                }

                if ($clean === null) {
                    $deletes[$recordId][] = $key;
                } else {
                    $upserts[] = [
                        'school_id'  => $school->id,
                        'applies_to' => $appliesTo,
                        'record_id'  => $recordId,
                        'field_key'  => $key,
                        'value'      => $clean,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
                $touchedRecords[$recordId] = $record;
                $changedFields++;
            }
        }

        foreach ($touchedRecords as $record) {
            if ($record->isDirty()) {
                $record->save();
            }
        }

        if ($upserts) {
            // Chunked so a whole-class paste stays well inside placeholder limits.
            foreach (array_chunk($upserts, 500) as $chunk) {
                ComplianceFieldValue::upsert(
                    $chunk,
                    ['school_id', 'applies_to', 'record_id', 'field_key'],
                    ['value', 'updated_at']
                );
            }
        }

        foreach ($deletes as $recordId => $keys) {
            ComplianceFieldValue::where('school_id', $school->id)
                ->where('applies_to', $appliesTo)
                ->where('record_id', $recordId)
                ->whereIn('field_key', $keys)
                ->delete();
        }

        return ['records' => count($touchedRecords), 'fields' => $changedFields];
    }

    /**
     * Bulk-load custom field values for many records (one query — no N+1), for
     * list/completeness views.
     *
     * @param int[] $recordIds
     * @return array<int, array<string, mixed>> record_id => (field_key => value)
     */
    public function bulkCustomValues(School $school, string $appliesTo, array $recordIds): array
    {
        if (empty($recordIds)) {
            return [];
        }
        $rows = ComplianceFieldValue::where('school_id', $school->id)
            ->where('applies_to', $appliesTo)
            ->whereIn('record_id', $recordIds)
            ->get(['record_id', 'field_key', 'value']);

        $out = [];
        foreach ($rows as $r) {
            $out[$r->record_id][$r->field_key] = $r->value;
        }
        return $out;
    }

    /** Laravel validation rules for the active fields of an owner type, key => rule. */
    public function validationRules(School $school, string $appliesTo): array
    {
        $rules = [];
        foreach ($this->activeFields($school, $appliesTo, includeHidden: true) as $f) {
            $rules['values.' . $f['key']] = $f['validation'] ?: 'nullable';
        }
        return $rules;
    }

    // ---------------------------------------------------------------------
    // Mutations
    // ---------------------------------------------------------------------

    /** Install a pack for a school. First install becomes primary automatically. */
    public function install(School $school, string $packKey, ?int $userId = null, ?bool $primary = null): SchoolPackInstall
    {
        if (!$this->registry->exists($packKey)) {
            throw new \InvalidArgumentException("Unknown compliance pack: {$packKey}");
        }

        $this->flushMemo();

        $hasPrimary = SchoolPackInstall::where('school_id', $school->id)->where('is_primary', true)->exists();
        $makePrimary = $primary ?? !$hasPrimary;

        if ($makePrimary) {
            SchoolPackInstall::where('school_id', $school->id)->update(['is_primary' => false]);
        }

        return SchoolPackInstall::updateOrCreate(
            ['school_id' => $school->id, 'pack_key' => $packKey],
            [
                'is_primary'   => $makePrimary,
                'installed_by' => $userId,
                'installed_at' => now(),
            ]
        );
    }

    /**
     * Uninstall a pack. Field VALUES are never destroyed — only the activation
     * is removed, so re-installing restores everything. If the primary is
     * removed, the next remaining pack is promoted.
     */
    public function uninstall(School $school, string $packKey): void
    {
        $this->flushMemo();

        $install = SchoolPackInstall::where('school_id', $school->id)->where('pack_key', $packKey)->first();
        if (!$install) {
            return;
        }
        $wasPrimary = $install->is_primary;
        $install->delete();

        if ($wasPrimary) {
            $next = SchoolPackInstall::where('school_id', $school->id)->first();
            $next?->update(['is_primary' => true]);
        }
    }

    /** Set (or clear) a per-school field override. Null flags fall back to default. */
    public function setOverride(School $school, string $appliesTo, string $fieldKey, ?bool $visible, ?bool $required, ?string $label): SchoolFieldOverride
    {
        $this->flushMemo();

        return SchoolFieldOverride::updateOrCreate(
            ['school_id' => $school->id, 'applies_to' => $appliesTo, 'field_key' => $fieldKey],
            ['visible' => $visible, 'required' => $required, 'label_override' => $label ?: null]
        );
    }

    /**
     * Union of profile-editor sections across all installed packs (always at
     * least 'identity'). Decides which sections the School Profile editor shows.
     *
     * @return string[]
     */
    public function profileSections(School $school): array
    {
        $sections = ['identity'];
        foreach ($this->installedPacks($school) as $pack) {
            $sections = array_merge($sections, $pack->profileSections());
        }
        return array_values(array_unique($sections));
    }

    /** @return array<string, SchoolFieldOverride> keyed by field_key */
    private function overrideMap(School $school, string $appliesTo): array
    {
        return SchoolFieldOverride::where('school_id', $school->id)
            ->where('applies_to', $appliesTo)
            ->get()
            ->keyBy('field_key')
            ->all();
    }
}

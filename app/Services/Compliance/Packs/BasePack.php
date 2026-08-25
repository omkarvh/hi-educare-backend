<?php

namespace App\Services\Compliance\Packs;

/**
 * A Compliance Pack — a self-describing, seedable bundle of everything a
 * country/board needs for statutory compliance. Same registry pattern as the
 * payment-gateway / export-source / SMS-gateway plugins already in the codebase.
 *
 * A school INSTALLS a pack (one row in school_pack_installs) and the field
 * layer, document vault, validator and government reports all activate from the
 * pack's declarations. Uninstalling hides everything without destroying data.
 *
 * Phases fill in the later hooks:
 *   - fields()            → Phase 0/3 (unified field layer)
 *   - documentCategories()→ Phase 2 (statutory document vault)
 *   - validatorKeys()     → Phase 4 (ComplianceRuleEngine)
 *   - reportKeys()        → Phase 4 (GovernmentReportBuilder)
 *   - checklistKeys()     → Phase 5 (inspection checklists)
 *
 * Later phases only add methods/return values here — nothing else in the
 * module needs to know which pack is installed.
 */
abstract class BasePack
{
    /** Stable machine key, e.g. 'in_cbse'. Stored in school_pack_installs.pack_key. */
    abstract public function key(): string;

    /** Human label, e.g. 'India — CBSE / UDISE+'. */
    abstract public function label(): string;

    /** Short marketing/explanatory line for the pack card. */
    abstract public function description(): string;

    /** ISO country hint used by suggestFor() (e.g. 'IN', 'KE', null for generic). */
    public function country(): ?string
    {
        return null;
    }

    /** Board/curriculum hint (e.g. 'CBSE', 'STATE', 'CBC', null). */
    public function board(): ?string
    {
        return null;
    }

    /** Font Awesome 5 icon (panel ships FA 5.15.4 — no FA6-only names). */
    public function icon(): string
    {
        return 'fas fa-shield-alt';
    }

    /**
     * All fields this pack contributes.
     *
     * @return FieldDefinition[]
     */
    public function fields(): array
    {
        return [];
    }

    /**
     * Fields filtered to one owner type.
     *
     * @return FieldDefinition[]
     */
    public function fieldsFor(string $appliesTo): array
    {
        return array_values(array_filter(
            $this->fields(),
            fn (FieldDefinition $f) => $f->appliesTo === $appliesTo
        ));
    }

    /**
     * Statutory document categories this pack expects (Phase 2 vault).
     * key => ['label' => ..., 'owner' => school|student|staff, 'expires' => bool]
     *
     * @return array<string, array>
     */
    public function documentCategories(): array
    {
        return [];
    }

    /**
     * Existing core columns to show/hide by default when this pack is the
     * primary pack. column_name => visible(bool). Non-India packs use this to
     * hide caste / bpl / aadhaar etc. Consumed by FieldLayerService as the
     * default before per-school overrides.
     *
     * @return array<string, bool>
     */
    public function coreFieldToggles(): array
    {
        return [];
    }

    /** Validator rule keys enabled by this pack (Phase 4). @return string[] */
    public function validatorKeys(): array
    {
        return [];
    }

    /** Government report builder keys enabled by this pack (Phase 4). @return string[] */
    public function reportKeys(): array
    {
        return [];
    }

    /** Inspection checklist template keys (Phase 5). @return string[] */
    public function checklistKeys(): array
    {
        return [];
    }

    /**
     * Which sections of the School Compliance Profile editor this pack wants.
     * Union across all installed packs decides what a school sees, so an
     * international school never sees UDISE infrastructure or CBSE SQAAF.
     * Valid: 'identity', 'society', 'affiliation', 'infrastructure', 'sqaaf'.
     *
     * @return string[]
     */
    public function profileSections(): array
    {
        return ['identity'];
    }

    /**
     * How strongly this pack matches a school's country/board, for onboarding
     * auto-suggest. Higher wins. 0 = no match. Generic returns 1 as a floor.
     */
    public function matchScore(?string $countryCode, ?string $board): int
    {
        $score = 0;
        if ($this->country() && $countryCode && strtoupper($countryCode) === strtoupper($this->country())) {
            $score += 2;
        }
        if ($this->board() && $board && strtoupper($board) === strtoupper($this->board())) {
            $score += 3;
        }
        return $score;
    }

    public function toArray(): array
    {
        return [
            'key'         => $this->key(),
            'label'       => $this->label(),
            'description' => $this->description(),
            'country'     => $this->country(),
            'board'       => $this->board(),
            'icon'        => $this->icon(),
            'field_count' => count($this->fields()),
        ];
    }
}

<?php

namespace App\Services\Compliance\Packs;

/**
 * The safe default for any school outside a country/board we ship a dedicated
 * pack for. It adds NO statutory fields and, importantly, HIDES the India-centric
 * core columns that ship on the students table (caste, BPL, RTE, Aadhaar) so an
 * international school never sees fields that do not apply to it.
 */
class GenericPack extends BasePack
{
    public function key(): string
    {
        return 'generic';
    }

    public function label(): string
    {
        return 'Generic / International';
    }

    public function description(): string
    {
        return 'No country-specific statutory fields. Hides India-only columns (caste, BPL, RTE, Aadhaar). Safe default for schools outside India/Kenya.';
    }

    public function icon(): string
    {
        return 'fas fa-globe';
    }

    /** Hide the India-specific core columns for non-India schools. */
    public function coreFieldToggles(): array
    {
        return [
            'caste'          => false,
            'sub_caste'      => false,
            'is_bpl'         => false,
            'is_rte'         => false,
            'father_aadhaar' => false,
            'mother_aadhaar' => false,
        ];
    }

    /** Generic is always a valid floor match. */
    public function matchScore(?string $countryCode, ?string $board): int
    {
        return 1;
    }
}

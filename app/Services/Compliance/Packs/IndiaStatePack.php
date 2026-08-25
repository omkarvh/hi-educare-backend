<?php

namespace App\Services\Compliance\Packs;

/**
 * India — State boards. UDISE+ is common to all Indian schools, so this reuses
 * the CBSE pack's UDISE student/teacher/school fields but drops the CBSE-only
 * affiliation field, documents, reports and checklists. State-specific fields can
 * be layered on later without touching the CBSE pack.
 */
class IndiaStatePack extends IndiaCbsePack
{
    public function key(): string
    {
        return 'in_state';
    }

    public function label(): string
    {
        return 'India — State Board / UDISE+';
    }

    public function description(): string
    {
        return 'UDISE+ student, teacher and school fields plus common statutory documents, without CBSE-only affiliation (SARAS/OASIS).';
    }

    public function board(): ?string
    {
        return 'STATE';
    }

    public function icon(): string
    {
        return 'fas fa-landmark';
    }

    /** Same UDISE fields as CBSE, minus the CBSE affiliation number. */
    public function fields(): array
    {
        return array_values(array_filter(
            parent::fields(),
            fn (FieldDefinition $f) => $f->key !== 'affiliation_no'
        ));
    }

    public function documentCategories(): array
    {
        $cats = parent::documentCategories();
        unset($cats['affiliation_letter']);
        return $cats;
    }

    public function reportKeys(): array
    {
        return ['udise_student', 'udise_teacher', 'udise_school'];
    }

    public function checklistKeys(): array
    {
        return ['annual_inspection'];
    }

    public function profileSections(): array
    {
        return ['identity', 'society', 'infrastructure'];
    }
}

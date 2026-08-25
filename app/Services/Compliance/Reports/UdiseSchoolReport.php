<?php

namespace App\Services\Compliance\Reports;

use App\Models\School;
use App\Services\Compliance\ComplianceProfileService;

/**
 * UDISE+ school profile export — a Field/Value sheet of the institutional
 * profile and infrastructure (verify against the current official template).
 */
class UdiseSchoolReport extends BaseGovernmentReport
{
    public function key(): string
    {
        return 'udise_school';
    }

    public function label(): string
    {
        return 'UDISE+ School Profile';
    }

    public function description(): string
    {
        return 'Institutional profile: UDISE code, recognition, management, board, and infrastructure.';
    }

    public function appliesTo(): string
    {
        return 'school';
    }

    public function columns(): array
    {
        return ['Field', 'Value'];
    }

    public function rows(School $school): iterable
    {
        $profile = app(ComplianceProfileService::class)->forSchool($school);

        $pairs = [
            'School Name'        => $school->name,
            'UDISE+ Code'        => $profile->udise_code,
            'Recognition No.'    => $profile->recognition_no,
            'Management Type'    => $profile->management_type,
            'School Category'    => $profile->school_category,
            'Board'              => $profile->board,
            'Medium(s)'          => is_array($profile->mediums) ? implode(', ', $profile->mediums) : null,
            'Minority Group'     => $profile->minority_group,
            'Year Established'   => $profile->established_year,
            'Affiliation No.'    => $profile->affiliation_no,
            'Affiliation Valid To' => optional($profile->affiliation_valid_to)->format('Y-m-d'),
        ];

        foreach ($pairs as $label => $value) {
            yield [$label, $value];
        }

        // Infrastructure flags/counts.
        foreach ((array) $profile->infra as $key => $value) {
            $display = is_bool($value) ? ($value ? 'Yes' : 'No') : $value;
            yield ['Infra: ' . ucwords(str_replace('_', ' ', (string) $key)), $display];
        }
    }
}

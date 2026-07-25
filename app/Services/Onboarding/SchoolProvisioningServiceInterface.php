<?php

namespace App\Services\Onboarding;

use App\Models\OnboardingTemplate;
use App\Models\School;
use Illuminate\Support\Collection;

interface SchoolProvisioningServiceInterface
{
    /**
     * Templates available to a school: active templates whose country_code matches
     * the school's region, plus active global templates.
     *
     * @return Collection<int,OnboardingTemplate>
     */
    public function templatesForSchool(School $school): Collection;

    /**
     * Idempotently seed the selected scopes from a template into a school.
     *
     * Safe to call from the SuperAdmin context (no auth-scoped school): the service
     * sets school_id explicitly and never relies on the global SchoolScope.
     *
     * @param  string[]  $scopes  subset of ['classes','subjects','grades','fees','terms']
     */
    public function applyTemplate(
        School $school,
        OnboardingTemplate $template,
        array $scopes = ['classes', 'subjects', 'grades', 'fees', 'terms']
    ): ProvisionResult;

    /**
     * Idempotently seed grade bands into a school, independent of any template.
     *
     * Exists so the self-serve onboarding wizard can provision grades from the chips the
     * admin actually picked (and edited) rather than applying a whole template wholesale.
     * Shares the same tenancy-safe write path as applyTemplate().
     *
     * @param  array<int, array{name: string, min: float|int, max: float|int, description?: string|null}>  $bands
     */
    public function provisionGrades(School $school, array $bands): ProvisionResult;

    /**
     * Idempotently seed fee types into a school, independent of any template.
     *
     * @param  string[]  $names
     */
    public function provisionFeeTypes(School $school, array $names): ProvisionResult;
}

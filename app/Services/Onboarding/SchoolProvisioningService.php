<?php

namespace App\Services\Onboarding;

use App\Models\FeeType;
use App\Models\Grade;
use App\Models\OnboardingTemplate;
use App\Models\OnboardingTemplateItem;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Seeds a school's initial structure (classes, subjects, grades, fee types …)
 * from a region-aware {@see OnboardingTemplate}.
 *
 * Tenancy contract: every write sets `school_id` explicitly and every idempotency
 * lookup is scoped manually with `withoutGlobalScope(SchoolScope::class)`. This makes
 * the service correct when invoked from the SuperAdmin area, where the authenticated
 * user has no `school_id` and the global scope would otherwise return every school's rows.
 *
 * @see docs/dynamic-onboarding-templates-plan.md
 */
class SchoolProvisioningService implements SchoolProvisioningServiceInterface
{
    /** Maps a template item type to the scope key that gates it. */
    private const TYPE_SCOPE = [
        OnboardingTemplateItem::TYPE_CLASS_GROUP   => 'classes',
        OnboardingTemplateItem::TYPE_SUBJECT_GROUP => 'subjects',
        OnboardingTemplateItem::TYPE_GRADE_SCALE   => 'grades',
        OnboardingTemplateItem::TYPE_FEE_TYPE      => 'fees',
        OnboardingTemplateItem::TYPE_TERM_SET      => 'terms',
    ];

    public function templatesForSchool(School $school): Collection
    {
        return OnboardingTemplate::query()
            ->active()
            ->forCountry($school->country_code)
            ->with('items')
            ->orderByDesc('is_default')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function applyTemplate(
        School $school,
        OnboardingTemplate $template,
        array $scopes = ['classes', 'subjects', 'grades', 'fees', 'terms']
    ): ProvisionResult {
        $result = new ProvisionResult();
        $enabled = array_flip($scopes);

        DB::transaction(function () use ($school, $template, $enabled, $result) {
            foreach ($template->items()->orderBy('sort_order')->get() as $item) {
                $scope = self::TYPE_SCOPE[$item->type] ?? null;
                if ($scope === null || ! isset($enabled[$scope])) {
                    continue;
                }

                match ($item->type) {
                    OnboardingTemplateItem::TYPE_CLASS_GROUP   => $this->applyClassGroup($school->id, $item, $result),
                    OnboardingTemplateItem::TYPE_SUBJECT_GROUP => $this->applySubjectGroup($school->id, $item, $result),
                    OnboardingTemplateItem::TYPE_GRADE_SCALE   => $this->applyGradeScale($school->id, $item, $result),
                    OnboardingTemplateItem::TYPE_FEE_TYPE      => $this->applyFeeTypes($school->id, $item, $result),
                    OnboardingTemplateItem::TYPE_TERM_SET      => $this->applyTerms($school->id, $item, $result),
                    default                                    => null,
                };
            }
        });

        return $result;
    }

    private function applyClassGroup(int $schoolId, OnboardingTemplateItem $item, ProvisionResult $result): void
    {
        $classes  = (array) ($item->payload['classes'] ?? []);
        $sections = array_values(array_filter((array) ($item->payload['sections'] ?? ['A'])));
        if (empty($sections)) {
            $sections = ['A'];
        }

        foreach ($classes as $className) {
            $className = trim((string) $className);
            if ($className === '') {
                continue;
            }

            [$class, $created] = $this->firstOrCreateScoped(SchoolClass::class, $schoolId, ['name' => $className]);
            $result->add('classes', $created ? 1 : 0, $created ? 0 : 1);

            foreach ($sections as $sectionName) {
                $sectionName = trim((string) $sectionName);
                if ($sectionName === '') {
                    continue;
                }
                [, $secCreated] = $this->firstOrCreateScoped(Section::class, $schoolId, [
                    'name'            => $sectionName,
                    'school_class_id' => $class->id,
                ]);
                $result->add('sections', $secCreated ? 1 : 0, $secCreated ? 0 : 1);
            }
        }
    }

    private function applySubjectGroup(int $schoolId, OnboardingTemplateItem $item, ProvisionResult $result): void
    {
        $subjects = (array) ($item->payload['subjects'] ?? []);
        $type     = (string) ($item->payload['type'] ?? 'compulsory');

        foreach ($subjects as $subjectName) {
            $subjectName = trim((string) $subjectName);
            if ($subjectName === '') {
                continue;
            }
            [, $created] = $this->firstOrCreateScoped(
                Subject::class,
                $schoolId,
                ['name' => $subjectName],
                ['type' => $type]
            );
            $result->add('subjects', $created ? 1 : 0, $created ? 0 : 1);
        }
    }

    public function provisionGrades(School $school, array $bands): ProvisionResult
    {
        $result = new ProvisionResult();

        DB::transaction(fn () => $this->seedGrades($school->id, $bands, $result));

        return $result;
    }

    public function provisionFeeTypes(School $school, array $names): ProvisionResult
    {
        $result = new ProvisionResult();

        DB::transaction(fn () => $this->seedFeeTypes($school->id, $names, $result));

        return $result;
    }

    private function applyGradeScale(int $schoolId, OnboardingTemplateItem $item, ProvisionResult $result): void
    {
        $this->seedGrades($schoolId, (array) ($item->payload['bands'] ?? []), $result);
    }

    private function applyFeeTypes(int $schoolId, OnboardingTemplateItem $item, ProvisionResult $result): void
    {
        $this->seedFeeTypes($schoolId, (array) ($item->payload['types'] ?? []), $result);
    }

    /**
     * @param  array<int, array{name?: string, min?: mixed, max?: mixed, description?: mixed}>  $bands
     */
    private function seedGrades(int $schoolId, array $bands, ProvisionResult $result): void
    {
        foreach ($bands as $band) {
            $name = trim((string) ($band['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            [, $created] = $this->firstOrCreateScoped(
                Grade::class,
                $schoolId,
                ['name' => $name],
                [
                    'min_percentage' => (float) ($band['min'] ?? 0),
                    'max_percentage' => (float) ($band['max'] ?? 0),
                    'description'    => $band['description'] ?? null,
                ]
            );
            $result->add('grades', $created ? 1 : 0, $created ? 0 : 1);
        }
    }

    /**
     * @param  string[]  $names
     */
    private function seedFeeTypes(int $schoolId, array $names, ProvisionResult $result): void
    {
        foreach ($names as $feeName) {
            $feeName = trim((string) $feeName);
            if ($feeName === '') {
                continue;
            }
            [, $created] = $this->firstOrCreateScoped(FeeType::class, $schoolId, ['name' => $feeName]);
            $result->add('fees', $created ? 1 : 0, $created ? 0 : 1);
        }
    }

    /**
     * Academic terms / session format. There is no term-storage table in the schema
     * yet, so this is intentionally deferred: the data can be authored on the template
     * but is not seeded. Tracked for a future phase.
     */
    private function applyTerms(int $schoolId, OnboardingTemplateItem $item, ProvisionResult $result): void
    {
        $result->add('terms', 0, 0);
        $result->note('Term set "' . $item->label . '" not applied: no term storage in current schema (deferred).');
    }

    /**
     * Tenant-safe firstOrCreate. Bypasses the global SchoolScope and filters by an
     * explicit school_id, then sets school_id directly on create (works even when the
     * column is guarded, e.g. FeeType).
     *
     * @param  class-string<Model>  $modelClass
     * @param  array<string,mixed>  $match
     * @param  array<string,mixed>  $extra
     * @return array{0:Model,1:bool}  [model, wasCreated]
     */
    private function firstOrCreateScoped(string $modelClass, int $schoolId, array $match, array $extra = []): array
    {
        $query = $modelClass::withoutGlobalScope(SchoolScope::class)->where('school_id', $schoolId);
        foreach ($match as $column => $value) {
            $query->where($column, $value);
        }

        if ($existing = $query->first()) {
            return [$existing, false];
        }

        /** @var Model $model */
        $model = new $modelClass();
        foreach (array_merge($match, $extra) as $column => $value) {
            $model->{$column} = $value;
        }
        $model->school_id = $schoolId;
        $model->save();

        return [$model, true];
    }
}

<?php

namespace Tests\Feature;

use App\Models\FeeType;
use App\Models\Grade;
use App\Models\OnboardingTemplate;
use App\Models\OnboardingTemplateItem;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\User;
use App\Scopes\SchoolScope;
use App\Services\Onboarding\SchoolProvisioningServiceInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Exercises the region-aware onboarding template engine (Phase 1).
 * Runs against the dev MySQL database inside a rolled-back transaction.
 */
class OnboardingTemplateProvisioningTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $user;
    protected SchoolProvisioningServiceInterface $service;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        $this->school = School::query()->orderBy('id')->firstOrFail();
        $this->user = User::where('school_id', $this->school->id)->first()
            ?? User::create([
                'name' => 'Onboarding Test User',
                'email' => 'onboard_test_' . uniqid() . '@example.com',
                'password' => bcrypt('secret'),
                'user_type' => 'school_admin',
                'school_id' => $this->school->id,
            ]);
        $this->actingAs($this->user);

        $this->service = app(SchoolProvisioningServiceInterface::class);
    }

    private function makeTemplate(?string $countryCode = 'IN'): OnboardingTemplate
    {
        $tpl = OnboardingTemplate::create([
            'name'         => 'Test Template ' . uniqid(),
            'slug'         => 'test-template-' . uniqid(),
            'country_code' => $countryCode,
            'board'        => 'CBSE',
            'is_active'    => true,
        ]);

        $tpl->items()->createMany([
            ['type' => OnboardingTemplateItem::TYPE_CLASS_GROUP, 'label' => 'Primary', 'payload' => ['classes' => ['ZZ Class 1', 'ZZ Class 2'], 'sections' => ['A', 'B']]],
            ['type' => OnboardingTemplateItem::TYPE_SUBJECT_GROUP, 'label' => 'Core', 'payload' => ['type' => 'compulsory', 'subjects' => ['ZZ English', 'ZZ Maths']]],
            ['type' => OnboardingTemplateItem::TYPE_GRADE_SCALE, 'label' => 'Scale', 'payload' => ['bands' => [['name' => 'ZZ-A1', 'min' => 91, 'max' => 100]]]],
            ['type' => OnboardingTemplateItem::TYPE_FEE_TYPE, 'label' => 'Fees', 'payload' => ['types' => ['ZZ Tuition Fee']]],
        ]);

        return $tpl->fresh('items');
    }

    public function test_apply_template_seeds_all_scopes_scoped_to_school(): void
    {
        $tpl = $this->makeTemplate();

        $result = $this->service->applyTemplate($this->school, $tpl);

        $this->assertSame(2, $result->created('classes'));
        $this->assertSame(2, $result->created('subjects'));
        $this->assertSame(1, $result->created('grades'));
        $this->assertSame(1, $result->created('fees'));

        $sid = $this->school->id;
        $this->assertNotNull($this->scoped(SchoolClass::class, $sid, 'ZZ Class 1'));
        $this->assertNotNull($this->scoped(Subject::class, $sid, 'ZZ English'));
        $this->assertNotNull($this->scoped(Grade::class, $sid, 'ZZ-A1'));
        $this->assertNotNull($this->scoped(FeeType::class, $sid, 'ZZ Tuition Fee'));

        // Sections: 2 classes x 2 sections = 4, all tied to this school.
        $class = $this->scoped(SchoolClass::class, $sid, 'ZZ Class 1');
        $this->assertSame(2, Section::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $sid)->where('school_class_id', $class->id)->count());
    }

    public function test_apply_template_is_idempotent(): void
    {
        $tpl = $this->makeTemplate();

        $this->service->applyTemplate($this->school, $tpl);
        $second = $this->service->applyTemplate($this->school, $tpl);

        $this->assertSame(0, $second->created('classes'));
        $this->assertSame(0, $second->created('subjects'));
        $this->assertSame(0, $second->created('fees'));

        // Exactly one copy exists despite two runs.
        $this->assertSame(1, SchoolClass::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $this->school->id)->where('name', 'ZZ Class 1')->count());
    }

    public function test_apply_respects_selected_scopes(): void
    {
        $tpl = $this->makeTemplate();

        $result = $this->service->applyTemplate($this->school, $tpl, ['subjects']);

        $this->assertSame(2, $result->created('subjects'));
        $this->assertSame(0, $result->created('classes'));
        $this->assertNull($this->scoped(SchoolClass::class, $this->school->id, 'ZZ Class 1'));
    }

    public function test_templates_for_school_returns_region_and_global_only(): void
    {
        $code = $this->school->country_code ?: 'IN';
        $this->school->forceFill(['country_code' => $code])->save();

        $regional = $this->makeTemplate($code);
        $global   = $this->makeTemplate(null);
        $other    = $this->makeTemplate($code === 'ZZ' ? 'IN' : 'ZZ'); // non-matching region

        $ids = $this->service->templatesForSchool($this->school->fresh())->pluck('id');

        $this->assertTrue($ids->contains($regional->id));
        $this->assertTrue($ids->contains($global->id));
        $this->assertFalse($ids->contains($other->id));
    }

    private function scoped(string $modelClass, int $schoolId, string $name)
    {
        return $modelClass::withoutGlobalScope(SchoolScope::class)
            ->where('school_id', $schoolId)->where('name', $name)->first();
    }
}

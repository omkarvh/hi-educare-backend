<?php

namespace Tests\Feature;

use App\Http\Controllers\School\OnboardingController;
use App\Models\OnboardingTemplate;
use App\Models\OnboardingTemplateItem;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Phase 4: the onboarding wizard sources its class/subject preset chips from the
 * region-aware template catalog, falling back to the legacy constants only when no
 * template exists for the school's region.
 */
class OnboardingWizardPresetsTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected User $user;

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
                'name' => 'Wizard Test', 'email' => 'wiz_' . uniqid() . '@example.com',
                'password' => bcrypt('secret'), 'user_type' => 'school_admin', 'school_id' => $this->school->id,
            ]);
        $this->actingAs($this->user);
    }

    private function resolve(School $school): array
    {
        $method = new ReflectionMethod(OnboardingController::class, 'resolvePresets');
        $method->setAccessible(true);
        return $method->invoke(app(OnboardingController::class), $school);
    }

    public function test_presets_come_from_region_template_when_present(): void
    {
        $this->school->forceFill(['country_code' => 'IN'])->save();

        $tpl = OnboardingTemplate::create([
            'name' => 'Wiz Tpl ' . uniqid(), 'slug' => 'wiz-' . uniqid(),
            'country_code' => 'IN', 'is_active' => true,
        ]);
        $tpl->items()->createMany([
            ['type' => OnboardingTemplateItem::TYPE_CLASS_GROUP, 'label' => 'ZZ Wizard Classes', 'icon' => 'fa-star', 'payload' => ['classes' => ['ZZ A', 'ZZ B'], 'sections' => ['A']]],
            ['type' => OnboardingTemplateItem::TYPE_SUBJECT_GROUP, 'label' => 'ZZ Wizard Subjects', 'payload' => ['subjects' => ['ZZ Maths']]],
        ]);

        [$classPresets, $subjectPresets] = $this->resolve($this->school->fresh());

        $classLabels = array_column($classPresets, 'label');
        $subjectLabels = array_column($subjectPresets, 'label');

        $this->assertContains('ZZ Wizard Classes', $classLabels);
        $this->assertContains('ZZ Wizard Subjects', $subjectLabels);

        // Payload shape matches what the blade consumes.
        $first = collect($classPresets)->firstWhere('label', 'ZZ Wizard Classes');
        $this->assertSame(['ZZ A', 'ZZ B'], $first['classes']);
        $this->assertSame('fa-star', $first['icon']);
    }

    public function test_falls_back_to_constants_when_no_template_for_region(): void
    {
        // A region with no templates and no global templates.
        $this->school->forceFill(['country_code' => 'ZZ'])->save();
        OnboardingTemplate::query()->update(['is_active' => false]); // ensure nothing matches

        [$classPresets, $subjectPresets] = $this->resolve($this->school->fresh());

        // Legacy constant keys are present (e.g. 'pre_primary', 'cbse_primary').
        $this->assertArrayHasKey('pre_primary', $classPresets);
        $this->assertArrayHasKey('cbse_primary', $subjectPresets);
    }
}

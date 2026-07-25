<?php

namespace Tests\Feature;

use App\Models\FeeType;
use App\Models\Grade;
use App\Models\OnboardingTemplate;
use App\Models\OnboardingTemplateItem;
use App\Models\Plan;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use App\Scopes\SchoolScope;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Phase 3: creating a school from SuperAdmin with an onboarding template selected
 * auto-seeds the school's structure and inherits the template's region.
 */
class SchoolCreateWithTemplateTest extends TestCase
{
    use DatabaseTransactions;

    protected User $root;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        $this->root = User::where('user_type', 'superadmin')
            ->where(function ($q) {
                $q->whereNull('is_restricted_admin')->orWhere('is_restricted_admin', false);
            })
            ->whereNull('school_id')
            ->firstOrFail();

        $this->actingAs($this->root);
    }

    private function makeTemplate(): OnboardingTemplate
    {
        $tpl = OnboardingTemplate::create([
            'name' => 'Seed Tpl ' . uniqid(), 'slug' => 'seed-tpl-' . uniqid(),
            'country_code' => 'IN', 'is_active' => true,
        ]);
        $tpl->items()->createMany([
            ['type' => OnboardingTemplateItem::TYPE_CLASS_GROUP, 'label' => 'P', 'payload' => ['classes' => ['ZZ C1', 'ZZ C2'], 'sections' => ['A']]],
            ['type' => OnboardingTemplateItem::TYPE_SUBJECT_GROUP, 'label' => 'S', 'payload' => ['type' => 'compulsory', 'subjects' => ['ZZ English']]],
            ['type' => OnboardingTemplateItem::TYPE_GRADE_SCALE, 'label' => 'G', 'payload' => ['bands' => [['name' => 'ZZ-A', 'min' => 90, 'max' => 100]]]],
            ['type' => OnboardingTemplateItem::TYPE_FEE_TYPE, 'label' => 'F', 'payload' => ['types' => ['ZZ Tuition']]],
        ]);

        return $tpl;
    }

    public function test_creating_school_with_template_seeds_and_inherits_region(): void
    {
        $tpl = $this->makeTemplate();
        $plan = Plan::first() ?? Plan::create([
            'name' => 'Test Plan ' . uniqid(), 'max_students' => 100,
            'price_monthly' => 0, 'price_yearly' => 0, 'storage_limit_mb' => 1024,
        ]);

        $name = 'Seeded School ' . uniqid();
        $email = 'seeded_' . uniqid() . '@example.com';

        $this->post(route('superadmin.schools.store'), [
            'school_name' => $name,
            'admin_name' => 'Admin',
            'admin_email' => $email,
            'plan_id' => $plan->id,
            'subscription_type' => 'monthly',
            'onboarding_template_id' => $tpl->id,
        ])->assertRedirect(route('superadmin.schools.index'));

        $school = School::withoutGlobalScope(SchoolScope::class)->where('name', $name)->firstOrFail();

        $this->assertSame('IN', $school->country_code);

        $sid = $school->id;
        $this->assertSame(2, SchoolClass::withoutGlobalScope(SchoolScope::class)->where('school_id', $sid)->where('name', 'like', 'ZZ %')->count());
        $this->assertSame(1, Subject::withoutGlobalScope(SchoolScope::class)->where('school_id', $sid)->where('name', 'ZZ English')->count());
        $this->assertSame(1, Grade::withoutGlobalScope(SchoolScope::class)->where('school_id', $sid)->where('name', 'ZZ-A')->count());
        $this->assertSame(1, FeeType::withoutGlobalScope(SchoolScope::class)->where('school_id', $sid)->where('name', 'ZZ Tuition')->count());
    }

    public function test_creating_school_without_template_seeds_nothing_extra(): void
    {
        $plan = Plan::first() ?? Plan::create([
            'name' => 'Test Plan ' . uniqid(), 'max_students' => 100,
            'price_monthly' => 0, 'price_yearly' => 0, 'storage_limit_mb' => 1024,
        ]);

        $name = 'Bare School ' . uniqid();
        $this->post(route('superadmin.schools.store'), [
            'school_name' => $name,
            'admin_name' => 'Admin',
            'admin_email' => 'bare_' . uniqid() . '@example.com',
            'plan_id' => $plan->id,
            'subscription_type' => 'monthly',
        ])->assertRedirect(route('superadmin.schools.index'));

        $school = School::withoutGlobalScope(SchoolScope::class)->where('name', $name)->firstOrFail();
        $this->assertSame(0, SchoolClass::withoutGlobalScope(SchoolScope::class)->where('school_id', $school->id)->count());
    }
}

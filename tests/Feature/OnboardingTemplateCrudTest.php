<?php

namespace Tests\Feature;

use App\Models\OnboardingTemplate;
use App\Models\OnboardingTemplateItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * SuperAdmin CRUD for onboarding templates (Phase 2). Drives the HTTP routes as a
 * root superadmin against the dev MySQL DB inside a rolled-back transaction.
 */
class OnboardingTemplateCrudTest extends TestCase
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
            ->first()
            ?? User::create([
                'name' => 'Root Test',
                'email' => 'root_test_' . uniqid() . '@example.com',
                'password' => bcrypt('secret'),
                'user_type' => 'superadmin',
                'is_restricted_admin' => false,
            ]);

        $this->actingAs($this->root);
    }

    public function test_index_lists_templates(): void
    {
        $this->get(route('superadmin.onboarding-templates.index'))
            ->assertOk()
            ->assertSee('Onboarding Templates');
    }

    public function test_store_creates_template_with_parsed_items(): void
    {
        $payload = [
            'name'         => 'Test Region ' . uniqid(),
            'country_code' => 'in',
            'board'        => 'CBSE',
            'is_active'    => '1',
            'sort_order'   => 3,
            'items'        => [
                ['type' => OnboardingTemplateItem::TYPE_CLASS_GROUP, 'label' => 'Primary', 'classes' => "Class 1\nClass 2", 'sections' => 'A, B'],
                ['type' => OnboardingTemplateItem::TYPE_GRADE_SCALE, 'label' => 'Scale', 'bands' => "A1,91,100\nA2,81,90"],
                ['type' => OnboardingTemplateItem::TYPE_FEE_TYPE, 'label' => 'Fees', 'types' => "Tuition Fee"],
                // Blank-label row must be dropped.
                ['type' => OnboardingTemplateItem::TYPE_SUBJECT_GROUP, 'label' => '', 'subjects' => "English"],
            ],
        ];

        $this->post(route('superadmin.onboarding-templates.store'), $payload)
            ->assertRedirect(route('superadmin.onboarding-templates.index'));

        $tpl = OnboardingTemplate::where('name', $payload['name'])->firstOrFail();

        $this->assertSame('IN', $tpl->country_code);           // upper-cased
        $this->assertSame(3, $tpl->items()->count());           // blank dropped

        $classItem = $tpl->items()->where('type', OnboardingTemplateItem::TYPE_CLASS_GROUP)->first();
        $this->assertSame(['Class 1', 'Class 2'], $classItem->payload['classes']);
        $this->assertSame(['A', 'B'], $classItem->payload['sections']);

        $gradeItem = $tpl->items()->where('type', OnboardingTemplateItem::TYPE_GRADE_SCALE)->first();
        $band = $gradeItem->payload['bands'][0];
        $this->assertSame('A1', $band['name']);
        $this->assertEquals(91, $band['min']);
        $this->assertEquals(100, $band['max']);
    }

    public function test_update_replaces_items(): void
    {
        $tpl = OnboardingTemplate::create([
            'name' => 'Upd ' . uniqid(), 'slug' => 'upd-' . uniqid(), 'is_active' => true,
        ]);
        $tpl->items()->create(['type' => OnboardingTemplateItem::TYPE_FEE_TYPE, 'label' => 'Old', 'payload' => ['types' => ['Old Fee']]]);

        $this->put(route('superadmin.onboarding-templates.update', $tpl), [
            'name' => $tpl->name,
            'items' => [
                ['type' => OnboardingTemplateItem::TYPE_SUBJECT_GROUP, 'label' => 'New', 'subjects' => "Maths\nScience", 'subject_type' => 'compulsory'],
            ],
        ])->assertRedirect(route('superadmin.onboarding-templates.index'));

        $tpl->refresh()->load('items');
        $this->assertSame(1, $tpl->items->count());
        $this->assertSame(OnboardingTemplateItem::TYPE_SUBJECT_GROUP, $tpl->items->first()->type);
        $this->assertSame(['Maths', 'Science'], $tpl->items->first()->payload['subjects']);
    }

    public function test_destroy_deletes_template_and_items(): void
    {
        $tpl = OnboardingTemplate::create(['name' => 'Del ' . uniqid(), 'slug' => 'del-' . uniqid(), 'is_active' => true]);
        $tpl->items()->create(['type' => OnboardingTemplateItem::TYPE_FEE_TYPE, 'label' => 'F', 'payload' => ['types' => ['X']]]);
        $id = $tpl->id;

        $this->delete(route('superadmin.onboarding-templates.destroy', $tpl))
            ->assertRedirect(route('superadmin.onboarding-templates.index'));

        $this->assertNull(OnboardingTemplate::find($id));
        $this->assertSame(0, OnboardingTemplateItem::where('onboarding_template_id', $id)->count());
    }
}

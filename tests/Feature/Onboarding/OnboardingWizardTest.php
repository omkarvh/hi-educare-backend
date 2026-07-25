<?php

namespace Tests\Feature\Onboarding;

use App\Models\AcademicSession;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\User;
use App\Services\Onboarding\SetupChecklist;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Phase 3 — onboarding correctness and depth.
 *
 * Two of these cover bugs that silently corrupted a school's setup state:
 *  - complete() marked ANY school as onboarded, even one with no session and no classes, and
 *    since DashboardController keys its redirect off that same column the school could then
 *    never be offered the wizard again;
 *  - skip() wrote onboarding_completed_at — the column meaning "fully set up" — so skipping
 *    lied about the school being configured.
 */
class OnboardingWizardTest extends TestCase
{
    use DatabaseTransactions;

    private School $school;
    private User $admin;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();
        cache()->flush();

        $this->school = School::create([
            'name' => 'Onboard High',
            'email' => 'ob_' . uniqid() . '@example.test',
        ]);

        $this->admin = User::create([
            'name' => 'Onboard Admin',
            'email' => 'obadmin_' . uniqid() . '@example.test',
            'password' => Hash::make('password'),
            'user_type' => 'school_admin',
            'school_id' => $this->school->id,
            'email_verified_at' => now(),
        ]);

        if ($role = Role::where('name', 'school_admin')->first()) {
            $this->admin->assignRole($role);
        }
    }

    private function giveSession(): void
    {
        AcademicSession::create([
            'school_id' => $this->school->id,
            'name' => '2026-2027',
            'is_current' => true,
        ]);
    }

    private function giveClass(): void
    {
        SchoolClass::create(['school_id' => $this->school->id, 'name' => 'Class 1']);
    }

    // ── complete() guard ──────────────────────────────────────────────────────

    public function test_onboarding_cannot_be_completed_with_nothing_set_up(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('school.onboarding.complete'))
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertNull($this->school->fresh()->onboarding_completed_at);
    }

    public function test_onboarding_can_be_completed_once_the_required_items_exist(): void
    {
        $this->giveSession();
        $this->giveClass();

        $this->actingAs($this->admin)
            ->postJson(route('school.onboarding.complete'))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNotNull($this->school->fresh()->onboarding_completed_at);
    }

    // ── skip() no longer lies ─────────────────────────────────────────────────

    public function test_skipping_does_not_mark_the_school_as_onboarded(): void
    {
        $this->actingAs($this->admin)
            ->post(route('school.onboarding.skip'))
            ->assertRedirect(route('school.dashboard'));

        $school = $this->school->fresh();

        $this->assertNull(
            $school->onboarding_completed_at,
            'Skipping must not claim the school is set up — it only dismisses the wizard.'
        );
        $this->assertNotNull($school->onboarding_dismissed_at);
    }

    public function test_a_dismissed_school_is_no_longer_forced_into_the_wizard(): void
    {
        // The subscription middleware runs before the dashboard controller, so the school needs
        // a live subscription for the onboarding redirect to be reachable at all.
        $this->school->update([
            'plan_id' => \App\Models\Plan::firstOrFail()->id,
            'status' => 'active',
            'subscription_ends_at' => now()->addYear(),
        ]);

        $this->giveSession();
        $this->giveClass();

        // Before dismissing, the dashboard bounces the admin straight back into the wizard.
        $this->actingAs($this->admin)
            ->get(route('school.dashboard'))
            ->assertRedirect(route('school.onboarding.index'));

        $this->school->update(['onboarding_dismissed_at' => now()]);

        // actingAs() reuses this same User instance across requests, and the first request above
        // cached its `school` relation. Drop it so the next request sees the school we just
        // updated rather than the stale copy. (Not an issue in production, where every request
        // hydrates a fresh user from the session.)
        $this->admin->unsetRelation('school');

        // After dismissing it must not. The dashboard has further preconditions of its own that
        // this fixture school does not satisfy, so it may still redirect elsewhere — the claim
        // under test is only that the destination is no longer the wizard. Paired with the
        // assertion above (which proves the redirect DOES fire when not dismissed), that pins
        // the behaviour down without depending on the whole dashboard being reachable.
        $location = $this->actingAs($this->admin)
            ->get(route('school.dashboard'))
            ->headers->get('Location');

        $this->assertNotSame(
            route('school.onboarding.index'),
            $location,
            'A school that dismissed the wizard must not be forced back into it.'
        );

        $this->assertNull(
            $this->school->fresh()->onboarding_completed_at,
            'Dismissing must still leave the school honestly marked as not-yet-set-up.'
        );
    }

    // ── resume-step derivation ────────────────────────────────────────────────

    public function test_a_school_with_classes_but_no_logo_still_gets_the_profile_step(): void
    {
        // The old cascade evaluated `hasSession && logo => 3` and then
        // `hasSession && hasClasses => 4`, so this exact school jumped to step 4 and could
        // never reach the profile step again.
        $this->giveSession();
        $this->giveClass();

        $this->actingAs($this->admin)
            ->get(route('school.onboarding.index'))
            ->assertOk()
            ->assertSee('step: 2', false);
    }

    // ── new grading & fees step ───────────────────────────────────────────────

    public function test_the_essentials_step_provisions_grades_and_fee_heads(): void
    {
        $this->giveSession();

        $this->actingAs($this->admin)
            ->postJson(route('school.onboarding.save-step'), [
                'step' => 'essentials',
                'grades' => [
                    ['name' => 'A1', 'min' => 91, 'max' => 100],
                    ['name' => 'A2', 'min' => 81, 'max' => 90],
                ],
                'fee_types' => ['Tuition Fee', 'Transport Fee'],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $school = $this->school->fresh();
        $this->assertSame(2, $school->grades()->count());
        $this->assertSame(2, $school->feeTypes()->count());
    }

    public function test_the_essentials_step_is_idempotent(): void
    {
        $this->giveSession();

        $payload = [
            'step' => 'essentials',
            'grades' => [['name' => 'A1', 'min' => 91, 'max' => 100]],
            'fee_types' => ['Tuition Fee'],
        ];

        $this->actingAs($this->admin)->postJson(route('school.onboarding.save-step'), $payload)->assertOk();
        $this->actingAs($this->admin)->postJson(route('school.onboarding.save-step'), $payload)->assertOk();

        // Re-running a step (a refresh, a double click) must not duplicate the school's data.
        $this->assertSame(1, $this->school->fresh()->grades()->count());
        $this->assertSame(1, $this->school->fresh()->feeTypes()->count());
    }

    public function test_a_grade_band_whose_max_is_below_its_min_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->postJson(route('school.onboarding.save-step'), [
                'step' => 'essentials',
                'grades' => [['name' => 'Broken', 'min' => 90, 'max' => 10]],
            ])
            ->assertStatus(422);
    }

    // ── checklist ─────────────────────────────────────────────────────────────

    public function test_the_checklist_reports_what_is_actually_missing(): void
    {
        $checklist = app(SetupChecklist::class);

        $this->assertFalse($checklist->canComplete($this->school));

        $this->giveSession();
        $this->giveClass();
        Subject::create(['school_id' => $this->school->id, 'name' => 'English']);

        $school = $this->school->fresh();
        $this->assertTrue($checklist->canComplete($school));

        $remainingKeys = array_column($checklist->remaining($school), 'key');
        $this->assertContains('grades', $remainingKeys);
        $this->assertContains('fee_types', $remainingKeys);
        $this->assertNotContains('classes', $remainingKeys);
    }
}

<?php

namespace Tests\Feature\Auth;

use App\Models\Plan;
use App\Models\School;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Phase 2 — the AJAX login/register work, and the friction removed from signup.
 *
 * The two forms were plain full-page POSTs with no AJAX anywhere under resources/views/auth,
 * so every failure cost a full document reload: fonts re-fetched, the particle animation
 * re-seeded, password fields wiped, and — worst — the math captcha regenerated, so a user who
 * merely mistyped their email had to solve a brand new sum.
 */
class RegistrationFrictionTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();
        cache()->flush();
    }

    private function makeUser(): User
    {
        $school = School::create(['name' => 'Frict High', 'email' => 'f_' . uniqid() . '@example.test']);

        return User::create([
            'name' => 'Frict Admin',
            'email' => 'frict_' . uniqid() . '@example.test',
            'password' => Hash::make('password'),
            'user_type' => 'school_admin',
            'school_id' => $school->id,
            'email_verified_at' => now(),
        ]);
    }

    // ── AJAX login ────────────────────────────────────────────────────────────

    public function test_login_returns_a_json_redirect_instead_of_a_302_when_asked(): void
    {
        $user = $this->makeUser();

        $this->postJson('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['redirect']);

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_bad_login_returns_field_errors_as_json_not_a_page_reload(): void
    {
        $user = $this->makeUser();

        $this->postJson('/login', ['email' => $user->email, 'password' => 'nope'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
    }

    // ── Per-step validation ───────────────────────────────────────────────────

    public function test_step_two_rejects_an_email_that_is_already_registered(): void
    {
        $existing = $this->makeUser();

        // The whole point: the user learns this at step 2, not after completing step 3.
        $this->postJson(route('register.validate-step'), [
            'step' => 2,
            'school_name' => 'New School',
            'name' => 'New Admin',
            'email' => $existing->email,
            'phone' => '9998887777',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_step_two_passes_with_good_details(): void
    {
        $this->postJson(route('register.validate-step'), [
            'step' => 2,
            'school_name' => 'Brand New School',
            'name' => 'New Admin',
            'email' => 'brandnew_' . uniqid() . '@example.test',
            'phone' => '9998887777',
        ])->assertOk();
    }

    public function test_the_step_probe_never_consumes_the_captcha(): void
    {
        // Probing a step must not be able to fail on, or burn, the captcha — that is only
        // checked on the real submit.
        $this->withSession(['captcha_answer' => 7, 'captcha_challenge' => '3 + 4']);

        $this->postJson(route('register.validate-step'), [
            'step' => 3,
            'password' => 'Str0ngPass',
            'password_confirmation' => 'Str0ngPass',
        ])->assertOk();

        $this->assertSame(7, session('captcha_answer'));
    }

    // ── Live availability ─────────────────────────────────────────────────────

    public function test_the_check_endpoint_reports_a_taken_email(): void
    {
        $existing = $this->makeUser();

        $this->postJson(route('register.check'), ['field' => 'email', 'value' => $existing->email])
            ->assertOk()
            ->assertJsonPath('available', false);
    }

    public function test_the_check_endpoint_reveals_the_slug_the_user_will_actually_get(): void
    {
        School::create(['name' => 'Collide Academy', 'slug' => 'collide-academy', 'email' => 'c_' . uniqid() . '@example.test']);

        // The slug is silently de-duplicated at registration. The user should see that BEFORE
        // committing, rather than discovering they are on "collide-academy-1" afterwards.
        $this->postJson(route('register.check'), ['field' => 'school_name', 'value' => 'Collide Academy'])
            ->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('slug', 'collide-academy-1');
    }

    // ── Password policy ───────────────────────────────────────────────────────

    public function test_a_password_without_symbols_is_accepted(): void
    {
        // symbols() + uncompromised() were dropped from the signup rules: the latter made a
        // live HIBP network call on the critical path of every registration.
        $this->postJson(route('register.validate-step'), [
            'step' => 3,
            'password' => 'Str0ngPassword',
            'password_confirmation' => 'Str0ngPassword',
        ])->assertOk();
    }

    public function test_a_weak_password_is_still_rejected(): void
    {
        $this->postJson(route('register.validate-step'), [
            'step' => 3,
            'password' => 'alllowercase',
            'password_confirmation' => 'alllowercase',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }

    // ── Full AJAX registration ────────────────────────────────────────────────

    public function test_a_school_can_register_over_ajax_and_gets_a_json_redirect(): void
    {
        Setting::updateOrCreate(['key' => 'reg_math_captcha_enabled'], ['value' => '0']);
        Setting::updateOrCreate(['key' => 'reg_enable_phone_verification'], ['value' => '0']);
        Setting::updateOrCreate(['key' => 'reg_enable_email_verification'], ['value' => '0']);
        cache()->flush();

        $plan = Plan::firstOrFail();
        $email = 'newschool_' . uniqid() . '@example.test';

        $this->postJson('/register', [
            'plan_id' => $plan->id,
            'school_name' => 'Ajax Academy ' . uniqid(),
            'name' => 'Ajax Admin',
            'email' => $email,
            'phone' => '9998887777',
            'password' => 'Str0ngPassword',
            'password_confirmation' => 'Str0ngPassword',
        ])
            ->assertOk()
            ->assertJsonStructure(['redirect']);

        $this->assertDatabaseHas('users', ['email' => $email, 'user_type' => 'school_admin']);
    }
}

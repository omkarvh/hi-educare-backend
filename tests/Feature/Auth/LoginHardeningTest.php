<?php

namespace Tests\Feature\Auth;

use App\Models\School;
use App\Models\Staff;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Phase 0 auth hardening.
 *
 * Covers the three defects that made the login system unsafe:
 *  - no brute-force protection on either the web or the API (the rate limiter lived in
 *    LoginRequest::authenticate(), which nothing called; and the custom `api` middleware
 *    group in bootstrap/app.php had dropped Laravel's default throttle:api),
 *  - login by admission number / staff ID card was dead code for the same reason,
 *  - the API resolved those IDs with an unscoped first(), so two schools sharing an ID
 *    could authenticate into the wrong tenant.
 *
 * Runs against the dev MySQL database inside a transaction, matching the convention in
 * tests/Feature/Academic. RefreshDatabase is not usable in this repo: the schema baseline
 * lives in database/migrations/archived/, which Laravel does not auto-discover, so
 * migrate:fresh cannot build the schema.
 */
class LoginHardeningTest extends TestCase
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

        // Throttle state lives in the cache (array store under phpunit, so this is
        // process-local). Clear it so one test's failed attempts cannot trip the next
        // test's limiter.
        cache()->flush();
    }

    private function makeSchool(string $name): School
    {
        return School::create([
            'name' => $name,
            'email' => 'sch_' . uniqid() . '@example.test',
        ]);
    }

    private function makeUser(School $school, string $type, string $password = 'password'): User
    {
        return User::create([
            'name' => 'Test ' . $type,
            'email' => $type . '_' . uniqid() . '@example.test',
            'password' => Hash::make($password),
            'user_type' => $type,
            'school_id' => $school->id,
            'email_verified_at' => now(),
        ]);
    }

    private function makeStudent(School $school, string $admissionNo, string $password = 'password'): User
    {
        $user = $this->makeUser($school, 'student', $password);

        Student::forceCreate([
            'school_id' => $school->id,
            'user_id' => $user->id,
            'admission_no' => $admissionNo,
            'roll_no' => '1',
            'first_name' => 'Test',
            'gender' => 'male',
            'date_of_birth' => '2010-01-01',
            'father_name' => 'Father',
            'father_phone' => '9999999999',
            'status' => 'active',
            'guardian_email' => $user->email,
        ]);

        return $user;
    }

    private function makeStaff(School $school, string $idCard, string $password = 'password'): User
    {
        $user = $this->makeUser($school, 'teacher', $password);

        Staff::forceCreate([
            'school_id' => $school->id,
            'user_id' => $user->id,
            'staff_id_card' => $idCard,
            'designation' => 'Teacher',
            'status' => 'active',
        ]);

        return $user;
    }

    // ── Brute-force protection ────────────────────────────────────────────────

    public function test_web_login_is_rate_limited_after_repeated_failures(): void
    {
        $school = $this->makeSchool('Rate Limit High');
        $user = $this->makeUser($school, 'school_admin');

        // LoginRequest allows 5 attempts per identifier+IP.
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertStringContainsString(
            'Too many login attempts',
            session('errors')->first('email'),
            'The 6th failed attempt must be refused by the throttle, not merely rejected as a bad password.'
        );
        $this->assertGuest();
    }

    public function test_rate_limiting_does_not_leak_across_different_accounts(): void
    {
        $school = $this->makeSchool('Rate Limit High');
        $victim = $this->makeUser($school, 'school_admin');
        $other = $this->makeUser($school, 'school_admin');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $victim->email, 'password' => 'wrong']);
        }

        // A different identifier from the same IP is still under the per-IP ceiling, so a
        // genuine user must not be locked out by someone else's failures.
        $this->post('/login', [
            'email' => $other->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($other);
    }

    public function test_api_login_is_rate_limited_after_repeated_failures(): void
    {
        $school = $this->makeSchool('Rate Limit High');
        $user = $this->makeUser($school, 'school_admin');

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', [
                'username' => $user->email,
                'password' => 'wrong-password',
                'device_name' => 'test-device',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/login', [
            'username' => $user->email,
            'password' => 'wrong-password',
            'device_name' => 'test-device',
        ])->assertStatus(429);
    }

    public function test_api_otp_send_is_rate_limited(): void
    {
        // Each call dispatches a real SMS/WhatsApp, so the send limiter is tighter (3/min).
        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/v1/otp-login/request', ['identifier' => '9998887777']);
        }

        $this->postJson('/api/v1/otp-login/request', ['identifier' => '9998887777'])
            ->assertStatus(429);
    }

    // ── Login by admission number / staff ID card ─────────────────────────────

    public function test_student_can_log_in_with_admission_number(): void
    {
        $school = $this->makeSchool('Greenwood High');
        $admissionNo = 'ADM-' . uniqid();
        $user = $this->makeStudent($school, $admissionNo);

        $this->post('/login', [
            'email' => $admissionNo,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_staff_can_log_in_with_staff_id_card(): void
    {
        $school = $this->makeSchool('Greenwood High');
        $idCard = 'EMP-' . uniqid();
        $user = $this->makeStaff($school, $idCard);

        $this->post('/login', [
            'email' => $idCard,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_api_login_accepts_a_staff_id_card(): void
    {
        $school = $this->makeSchool('Greenwood High');
        $idCard = 'EMP-' . uniqid();
        $user = $this->makeStaff($school, $idCard);

        $this->postJson('/api/v1/login', [
            'username' => $idCard,
            'password' => 'password',
            'device_name' => 'pixel',
        ])
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);
    }

    // ── Cross-tenant safety ───────────────────────────────────────────────────

    public function test_login_identifiers_are_globally_unique_so_no_two_schools_can_share_one(): void
    {
        // This is what actually makes ID-based login unambiguous, and it is a schema
        // guarantee rather than an application one — so pin it down. If someone later
        // relaxes these to per-school uniqueness (the more natural constraint for a
        // multi-tenant ERP), this test fails loudly and the resolver's ambiguity guard
        // becomes the live defence instead of dead code.
        $idCard = 'EMP-' . uniqid();
        $this->makeStaff($this->makeSchool('School A'), $idCard);

        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);

        $this->makeStaff($this->makeSchool('School B'), $idCard);
    }

    // ── Device tokens ─────────────────────────────────────────────────────────

    public function test_logging_in_on_a_second_device_does_not_revoke_the_first(): void
    {
        $school = $this->makeSchool('Greenwood High');
        $user = $this->makeUser($school, 'school_admin');

        foreach (['phone', 'tablet'] as $device) {
            $this->postJson('/api/v1/login', [
                'username' => $user->email,
                'password' => 'password',
                'device_name' => $device,
            ])->assertOk();
        }

        $this->assertEqualsCanonicalizing(
            ['phone', 'tablet'],
            $user->fresh()->tokens->pluck('name')->all(),
            'Signing in on a tablet must not sign the same user out of their phone.'
        );
    }

    public function test_logging_in_again_on_the_same_device_replaces_that_devices_token(): void
    {
        $school = $this->makeSchool('Greenwood High');
        $user = $this->makeUser($school, 'school_admin');

        foreach ([1, 2] as $ignored) {
            $this->postJson('/api/v1/login', [
                'username' => $user->email,
                'password' => 'password',
                'device_name' => 'phone',
            ])->assertOk();
        }

        $this->assertCount(
            1,
            $user->fresh()->tokens,
            'Re-logging in on the same device should replace its token, not accumulate them.'
        );
    }
}

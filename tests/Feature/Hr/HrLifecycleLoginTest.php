<?php

namespace Tests\Feature\Hr;

use App\Models\Staff;
use App\Models\User;

/**
 * Staff lifecycle login enforcement: suspended / resigned / terminated staff
 * are blocked from every login path, while active / on_leave staff and the
 * main school admin (no staff record) are unaffected.
 */
class HrLifecycleLoginTest extends HrTestCase
{
    public function test_is_access_revoked_reflects_employment_status(): void
    {
        foreach (['suspended', 'resigned', 'terminated'] as $blocked) {
            $staff = $this->makeStaff(['status' => $blocked]);
            $this->assertTrue($staff->isLoginBlocked(), "{$blocked} should be login-blocked");
            $this->assertTrue($staff->user->isAccessRevoked(), "{$blocked} user access should be revoked");
        }

        foreach (['active', 'on_leave'] as $allowed) {
            $staff = $this->makeStaff(['status' => $allowed]);
            $this->assertFalse($staff->isLoginBlocked(), "{$allowed} should NOT be login-blocked");
            $this->assertFalse($staff->user->isAccessRevoked(), "{$allowed} user access should remain");
        }
    }

    public function test_main_admin_without_staff_record_is_never_revoked(): void
    {
        // The seeded admin has no staff row.
        $this->assertNull(Staff::where('user_id', $this->admin->id)->first());
        $this->assertFalse($this->admin->isAccessRevoked());
    }

    public function test_suspended_staff_cannot_log_in_via_web(): void
    {
        $staff = $this->makeStaff(['status' => 'suspended']);

        $response = $this->post('/login', [
            'email'    => $staff->user->email,
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_active_staff_can_log_in_via_web(): void
    {
        $staff = $this->makeStaff(['status' => 'active']);

        $response = $this->post('/login', [
            'email'    => $staff->user->email,
            'password' => 'password123',
        ]);

        // No "deactivated" rejection (may either authenticate or route to OTP).
        $response->assertSessionHasNoErrors();
    }

    public function test_on_leave_staff_can_log_in_via_web(): void
    {
        $staff = $this->makeStaff(['status' => 'on_leave']);

        $this->post('/login', [
            'email'    => $staff->user->email,
            'password' => 'password123',
        ])->assertSessionHasNoErrors();
    }

    public function test_main_admin_can_log_in_via_web(): void
    {
        $this->post('/login', [
            'email'    => $this->admin->email,
            'password' => 'password123',
        ])->assertSessionHasNoErrors();
    }

    public function test_terminated_staff_cannot_log_in_via_api(): void
    {
        $staff = $this->makeStaff(['status' => 'terminated']);

        $response = $this->postJson('/api/v1/login', [
            'username'    => $staff->user->email,
            'password'    => 'password123',
            'device_name' => 'phpunit',
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('username');
    }

    public function test_active_staff_can_log_in_via_api(): void
    {
        $staff = $this->makeStaff(['status' => 'active']);

        $response = $this->postJson('/api/v1/login', [
            'username'    => $staff->user->email,
            'password'    => 'password123',
            'device_name' => 'phpunit',
        ]);

        $response->assertStatus(200)->assertJsonStructure(['token']);
    }

    public function test_setting_status_to_terminated_revokes_api_tokens(): void
    {
        $staff = $this->makeStaff(['status' => 'active']);
        $staff->user->createToken('phpunit');
        $this->assertSame(1, $staff->user->tokens()->count());

        $this->actingAs($this->admin)->put(
            route('school.staff.update', $staff),
            $this->staffUpdatePayload($staff, ['status' => 'terminated'])
        )->assertRedirect();

        $this->assertSame('terminated', $staff->fresh()->status);
        $this->assertSame(0, $staff->user->tokens()->count());
    }
}

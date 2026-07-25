<?php

namespace Tests\Feature\Auth;

use App\Models\School;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Phase 1 — the passwordless OTP login is actually reachable from the login page.
 *
 * The backend for this was complete and working (OtpPasswordlessController, OtpLoginService,
 * the otp-login.* routes, the otp_enabled toggles), but not one of the five login views ever
 * rendered an entry point: $otpLoginEnabled was computed, passed to the view, and ignored.
 * The feature was unreachable in production while looking finished in the code.
 *
 * These tests exist mainly so that cannot silently happen again — a login view that drops the
 * OTP partial now fails here rather than shipping a dead feature.
 */
class OtpLoginVisibilityTest extends TestCase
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

        // AuthenticatedSessionController::create() caches the platform toggle for 60s.
        cache()->flush();
    }

    /**
     * Toggles the PASSWORDLESS login button only.
     *
     * Deliberately not `otp_enabled_for_schools` — that is the two-factor setting, which forces an
     * OTP after the password for every school user. The two used to be the same flag, so showing
     * the passwordless button meant imposing 2FA on everyone; they are now independent.
     */
    private function setPlatformOtp(string $value): void
    {
        Setting::updateOrCreate(['key' => 'otp_passwordless_enabled'], ['value' => $value]);
        cache()->flush();
    }

    public function test_the_passwordless_button_does_not_depend_on_the_two_factor_setting(): void
    {
        // Two-factor ON, passwordless OFF → no button, and (crucially) the reverse case below
        // proves you can offer passwordless WITHOUT forcing 2FA on everyone.
        Setting::updateOrCreate(['key' => 'otp_enabled_for_schools'], ['value' => '1']);
        Setting::updateOrCreate(['key' => 'otp_passwordless_enabled'], ['value' => '0']);
        cache()->flush();

        $this->get('/login')->assertOk()->assertDontSee('Sign in with OTP');

        // Two-factor OFF, passwordless ON → button shows, password login untouched.
        Setting::updateOrCreate(['key' => 'otp_enabled_for_schools'], ['value' => '0']);
        Setting::updateOrCreate(['key' => 'otp_passwordless_enabled'], ['value' => '1']);
        cache()->flush();

        $this->get('/login')->assertOk()->assertSee('Sign in with OTP');
    }

    /**
     * Every login design must expose the OTP entry point and submit over AJAX — not just the
     * default one. Sourced from the catalog itself, so a NEW design added to
     * config/login_styles.php is automatically held to the same standard and cannot ship
     * without them.
     */
    public static function loginStyles(): array
    {
        // NOT config() — PHPUnit resolves data providers before the Laravel app boots, so the
        // config repository is empty at this point. Read the catalog file itself.
        $catalog = require __DIR__ . '/../../../config/login_styles.php';

        $styles = [];

        foreach (array_keys($catalog) as $style) {
            $styles[$style] = [$style];
        }

        return $styles;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('loginStyles')]
    public function test_every_login_design_renders_the_otp_entry_point_when_enabled(string $style): void
    {
        $this->setPlatformOtp('1');
        Setting::updateOrCreate(['key' => 'platform_login_style'], ['value' => $style]);
        cache()->flush();

        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign in with OTP')
            ->assertSee(route('otp-login.request'));
    }

    /**
     * Every design must submit over fetch, not a full-page POST.
     *
     * Only the default design originally did, so a school that picked one of the four alternate
     * designs still got the old jerky reload on a wrong password. All five now share
     * auth/partials/ajax-login.blade.php; this pins that down so a design cannot quietly
     * regress to a full page reload.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('loginStyles')]
    public function test_every_login_design_submits_over_ajax(string $style): void
    {
        Setting::updateOrCreate(['key' => 'platform_login_style'], ['value' => $style]);
        cache()->flush();

        $this->get('/login')
            ->assertOk()
            // The form is tagged for the shared partial to bind to...
            ->assertSee('data-ajax-login', false)
            // ...and the partial's script is actually on the page.
            ->assertSee('form[data-ajax-login]', false)
            // Guards against a broken @include rendering as literal text (which is exactly what
            // a bad edit produced the first time round).
            ->assertDontSee("('auth.partials", false);
    }

    public function test_the_otp_entry_point_is_hidden_when_the_feature_is_off(): void
    {
        $this->setPlatformOtp('0');

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Sign in with OTP');
    }

    public function test_an_unknown_identifier_reopens_the_panel_with_an_error(): void
    {
        $this->setPlatformOtp('1');

        $this->from('/login')
            ->post(route('otp-login.request'), ['identifier' => 'nobody@nowhere.test'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('identifier');

        // The panel must reopen on the bounce-back, otherwise the user lands on the password
        // form with no idea what happened to their request.
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-otpx-open="1"', false);
    }

    public function test_a_user_can_sign_in_end_to_end_with_a_one_time_code(): void
    {
        $this->setPlatformOtp('1');

        $school = School::create(['name' => 'OTP High', 'email' => 'otp_' . uniqid() . '@example.test']);
        $user = User::create([
            'name' => 'Otp Admin',
            'email' => 'otpadmin_' . uniqid() . '@example.test',
            'password' => Hash::make('password'),
            'user_type' => 'school_admin',
            'school_id' => $school->id,
            'email_verified_at' => now(),
        ]);

        // The OTP is stored hashed, so it cannot be read back from the database. Capture it
        // from the notification instead — LoginOtpNotification exposes it as a public property.
        Notification::fake();

        $this->post(route('otp-login.request'), ['identifier' => $user->email])
            ->assertSessionHasNoErrors();

        $code = null;
        Notification::assertSentTo($user, LoginOtpNotification::class, function ($notification) use (&$code) {
            $code = $notification->otp;
            return true;
        });

        $this->assertNotNull($code, 'Requesting a code should dispatch a LoginOtpNotification.');

        $this->post(route('otp-login.verify'), ['otp' => $code])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_code_does_not_sign_the_user_in(): void
    {
        $this->setPlatformOtp('1');

        $school = School::create(['name' => 'OTP High', 'email' => 'otp_' . uniqid() . '@example.test']);
        $user = User::create([
            'name' => 'Otp Admin',
            'email' => 'otpadmin_' . uniqid() . '@example.test',
            'password' => Hash::make('password'),
            'user_type' => 'school_admin',
            'school_id' => $school->id,
            'email_verified_at' => now(),
        ]);

        Notification::fake();
        $this->post(route('otp-login.request'), ['identifier' => $user->email]);

        $this->post(route('otp-login.verify'), ['otp' => '000000'])
            ->assertSessionHasErrors('otp');

        $this->assertGuest();
    }

    public function test_cancel_clears_the_flow_so_the_user_is_not_stranded(): void
    {
        $this->setPlatformOtp('1');

        // Simulate being mid-flow. These are persistent session keys, not flashes — without a
        // cancel route the user would land back on the OTP step on every future page load.
        $this->withSession(['otp_passwordless_user_id' => 123]);

        $this->get('/login')->assertSee('data-otpx-open="1"', false);

        $this->post(route('otp-login.cancel'))->assertRedirect(route('login'));

        $this->assertNull(session('otp_passwordless_user_id'));
        $this->get('/login')->assertSee('data-otpx-open="0"', false);
    }
}

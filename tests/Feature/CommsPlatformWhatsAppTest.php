<?php

namespace Tests\Feature;

use App\Channels\WhatsAppChannel;
use App\Models\CommsCreditTransaction;
use App\Models\CommsWallet;
use App\Models\NotificationTemplate;
use App\Models\NotificationType;
use App\Models\School;
use App\Models\Setting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use App\Notifications\Comms\CommsLowBalanceNotification;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Tests\TestCase;

/**
 * End-to-end coverage of the W4 platform-wallet WhatsApp path: an opted-in school
 * with balance is charged when the platform Meta send succeeds, refunded when it
 * permanently fails, and skipped (never sent) when the balance can't cover the rate.
 */
class CommsPlatformWhatsAppTest extends TestCase
{
    use DatabaseTransactions;

    protected School $school;
    protected WalletWhatsAppStub $notification;

    protected function setUp(): void
    {
        foreach (['DB_CONNECTION' => 'mysql', 'DB_DATABASE' => 'backend-webx'] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }

        parent::setUp();

        NotificationFacade::fake(); // capture the low-balance alert instead of mailing

        $this->school = School::firstOrFail();
        Cache::forget("comms_low_balance_alert_{$this->school->id}"); // reset alert throttle
        // Force the platform-wallet path: own gateway out of the picture.
        $this->school->whatsapp_enabled = false;
        $this->school->save();

        $type = NotificationType::firstOrCreate(
            ['name' => 'wallet_test_wa'],
            ['description' => 'Wallet test type', 'icon' => 'fas fa-vial', 'is_active' => true]
        );

        NotificationTemplate::updateOrCreate(
            ['school_id' => null, 'notification_type_id' => $type->id, 'channel' => 'whatsapp', 'language' => 'en'],
            [
                'provider'               => 'meta_cloud',
                'meta_template_name'     => 'wallet_test_tpl',
                'meta_template_language' => 'en',
                'meta_components'        => ['body' => ['name']],
                'category'               => 'utility',
                'body'                   => 'Result for {{name}}',
                'is_active'              => true,
            ]
        );

        Setting::updateOrCreate(['key' => 'platform_meta_phone_number_id'], ['value' => '123456789']);
        Setting::updateOrCreate(['key' => 'platform_meta_access_token'], ['value' => Crypt::encrypt('test-token')]);
        Setting::updateOrCreate(['key' => 'platform_meta_api_version'], ['value' => 'v21.0']);

        CommsWallet::updateOrCreate(
            ['school_id' => $this->school->id],
            ['balance' => 10.00, 'use_platform_whatsapp' => true, 'currency' => 'INR']
        );

        $this->notification = new WalletWhatsAppStub($this->school);
    }

    private function wallet(): CommsWallet
    {
        return CommsWallet::where('school_id', $this->school->id)->first();
    }

    public function test_successful_platform_send_debits_wallet_once(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.TEST']]], 200)]);

        (new WhatsAppChannel())->send($this->school, $this->notification);

        $this->assertEquals(9.15, (float) $this->wallet()->balance, 'Balance should drop by the utility rate (0.85).');
        $this->assertSame(1, CommsCreditTransaction::where('school_id', $this->school->id)
            ->where('type', 'debit')->where('channel', 'whatsapp')->where('category', 'utility')->count());
        Http::assertSent(fn ($req) => str_contains($req->url(), 'graph.facebook.com'));
    }

    public function test_permanent_failure_refunds_wallet(): void
    {
        // 400 with a non-transient error code → permanent failure → refund.
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'Bad template', 'code' => 131000]], 400)]);

        (new WhatsAppChannel())->send($this->school, $this->notification);

        $this->assertEquals(10.00, (float) $this->wallet()->balance, 'Debit must be refunded on permanent failure.');
        $this->assertSame(1, CommsCreditTransaction::where('school_id', $this->school->id)->where('type', 'refund')->count());
    }

    public function test_insufficient_balance_skips_send(): void
    {
        $this->wallet()->update(['balance' => 0.50]); // below the 0.85 utility rate

        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'x']]], 200)]);

        (new WhatsAppChannel())->send($this->school, $this->notification);

        $this->assertEquals(0.50, (float) $this->wallet()->balance, 'Balance must be untouched when it cannot cover the rate.');
        $this->assertSame(0, CommsCreditTransaction::where('school_id', $this->school->id)->where('type', 'debit')->count());
        Http::assertNothingSent();
        NotificationFacade::assertSentTo($this->school, CommsLowBalanceNotification::class);
    }
}

/**
 * Minimal notification using the template trait — drives the platform WhatsApp path
 * without dragging in the full ExamResult fixture graph.
 */
class WalletWhatsAppStub extends Notification
{
    use \App\Traits\RendersNotificationTemplates;

    public function __construct(public School $school)
    {
    }

    protected function notificationTypeName(): string
    {
        return 'wallet_test_wa';
    }

    protected function templateData(): array
    {
        return ['name' => 'Asha'];
    }

    public function toWhatsApp($notifiable): array
    {
        return ['to' => '9999999999', 'message' => 'Result for Asha', 'school' => $this->school];
    }
}

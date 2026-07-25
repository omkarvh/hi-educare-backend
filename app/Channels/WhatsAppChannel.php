<?php

namespace App\Channels;

use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use App\Exceptions\TransientWhatsAppException;
use App\Models\CommsCreditTransaction;
use App\Models\NotificationDeliverabilityLog;
use App\Services\Comms\CommsWalletService;
use App\Services\Comms\PlatformCommsConfig;
use App\Services\Gateways\MetaWhatsAppGateway;
use App\Services\Gateways\ThreeSixtyDialogGateway;
use App\Services\Notifications\RenderedTemplate;
use App\Services\WhatsAppGateways\SendWapiGateway;
use App\Services\WhatsAppGateways\WhatsAppGatewayRegistry;
use App\Services\WhatsAppGateways\WhatsAppMessage;

class WhatsAppChannel
{
    public function send($notifiable, Notification $notification)
    {
        if (!method_exists($notification, 'toWhatsApp')) {
            return;
        }

        $data = $notification->toWhatsApp($notifiable);
        $to = $data['to'] ?? null;
        $message = $data['message'] ?? null;
        $school = $data['school'] ?? null;

        // CHECK FOR TEST OVERRIDE
        if (isset($notifiable->test_phone_override) && !empty($notifiable->test_phone_override)) {
            $to = $notifiable->test_phone_override;
        }

        // 1. Basic Validation
        if (!$to || !$message || !$school) {
            Log::warning("WhatsApp Skipped: Missing critical data. School: " . ($school->id ?? 'N/A') . ", To: {$to}");
            return;
        }

        $isPlatformFallbackAllowed = !empty($data['platform_fallback']);

        // Provider routing (Phase 4): if the notification resolved an APPROVED
        // template (Meta Cloud / 360dialog) for WhatsApp, send via that provider's
        // Graph/template API instead of the free-text SendWAPI path. School-level
        // only — platform OTP fallbacks always use the free-text path below.
        if (!$isPlatformFallbackAllowed && $school->whatsapp_enabled
            && method_exists($notification, 'whatsAppRenderedTemplate')) {
            $rendered = $notification->whatsAppRenderedTemplate();
            if ($rendered instanceof RenderedTemplate && $rendered->isMetaTemplate()) {
                if ($this->sendViaTemplateProvider($notifiable, $notification, $rendered, $school, $to)) {
                    return; // handled (sent or permanently failed + logged)
                }
                // Provider unconfigured → fall through to free-text best-effort.
            }
        }
        // 1. Resolve the school's own free-text gateway — any registered
        // WhatsApp provider (whatsAppProviderConfig() normalizes the legacy
        // flat SendWAPI shape). Never for critical platform (OTP) messages:
        // those must always route via the superadmin platform gateway.
        $schoolGateway = null;
        if (!$isPlatformFallbackAllowed && $school && $school->whatsapp_enabled) {
            $providerConfig = $school->whatsAppProviderConfig();
            if ($providerConfig) {
                $schoolGateway = WhatsAppGatewayRegistry::make($providerConfig['provider'], $providerConfig['credentials']);
            }
        }

        // Communication Wallet: the school isn't using its own gateway but has opted
        // into the platform WhatsApp path. Send via the superadmin Meta config + the
        // approved platform template, debiting the wallet. Never for OTP fallbacks.
        if (!$schoolGateway && !$isPlatformFallbackAllowed && $school
            && $this->trySendViaPlatformWallet($notifiable, $notification, $school, $to)) {
            return;
        }

        // 2. Abort if we can't use school gateway AND platform fallback isn't allowed
        if (!$schoolGateway && !$isPlatformFallbackAllowed) {
            Log::warning("WhatsApp Skipped: School gateway disabled/unconfigured and platform fallback not allowed. School: " . ($school->id ?? 'N/A'));
            return;
        }

        // 3. Pick the final gateway: school's provider, or the platform
        // WA-panel credentials for OTP fallbacks / dead school gateways.
        if ($schoolGateway) {
            $gateway = $schoolGateway;
            $source = 'School';
        } else {
            $gateway = new SendWapiGateway([
                'api_url' => \App\Models\Setting::where('key', 'platform_whatsapp_api_url')->value('value') ?? 'https://wa.multischoolerp.com/send-message',
                'api_key' => \App\Models\Setting::where('key', 'platform_whatsapp_api_key')->value('value'),
                'sender'  => \App\Models\Setting::where('key', 'platform_whatsapp_sender')->value('value'),
            ]);
            $source = 'Platform';
        }

        Log::info("Sending WhatsApp to {$to} via {$source} gateway (" . get_class($gateway) . ').');

        $result = $gateway->sendText(new WhatsAppMessage(to: $to, body: $message));

        if ($result->ok) {
            event(new \Illuminate\Notifications\Events\NotificationSent($notifiable, $notification, 'whatsapp', [
                'provider' => class_basename($gateway),
                'source'   => $source,
                'to'       => $to,
            ]));
        } else {
            Log::error("WhatsApp failed via {$source} gateway.", [
                'gateway' => get_class($gateway),
                'school'  => $school->id ?? 'N/A',
                'error'   => $result->error,
                'raw'     => $result->raw !== null ? mb_substr($result->raw, 0, 300) : null,
            ]);
        }
    }

    /**
     * Send via an approved-template provider (Meta Cloud / 360dialog).
     *
     * @return bool true if handled (sent OR permanently failed and logged);
     *              false if the provider isn't configured so the caller should
     *              fall back to the free-text path.
     */
    private function sendViaTemplateProvider($notifiable, Notification $notification, RenderedTemplate $rendered, $school, string $to): bool
    {
        $config = json_decode($school->whatsapp_config, true) ?: [];
        $provider = $rendered->provider();
        $name = $rendered->template->meta_template_name;
        $lang = $rendered->template->meta_template_language ?: 'en';

        $data = method_exists($notification, 'whatsAppTemplateData')
            ? $notification->whatsAppTemplateData()
            : [];
        $components = $rendered->metaComponentValues($data);

        try {
            if ($provider === 'meta_cloud') {
                $cfg = $config['meta'] ?? [];
                if (empty($cfg['phone_number_id']) || empty($cfg['access_token'])) {
                    Log::warning('[WA] meta_cloud template selected but Meta config missing; falling back to free-text.', ['school_id' => $school->id ?? null]);
                    return false;
                }
                $ok = app(MetaWhatsAppGateway::class)->sendTemplate($cfg, $to, $name, $lang, $components);
            } elseif ($provider === '360dialog') {
                $creds = [
                    'key_id'    => $config['threesixty_key'] ?? ($config['key_id'] ?? null),
                    'namespace' => $config['threesixty_namespace'] ?? ($config['namespace'] ?? null),
                ];
                if (empty($creds['key_id'])) {
                    Log::warning('[WA] 360dialog template selected but key missing; falling back to free-text.', ['school_id' => $school->id ?? null]);
                    return false;
                }
                $ok = (new ThreeSixtyDialogGateway($creds))->sendTemplate($to, $name, $lang, $components);
            } else {
                return false;
            }

            $this->logDeliverability($notifiable, $notification, $school, $rendered->body, $ok ? 'sent' : 'failed', $ok ? null : "{$provider} rejected the template send");

            if ($ok) {
                event(new \Illuminate\Notifications\Events\NotificationSent($notifiable, $notification, 'whatsapp', ['provider' => $provider, 'template' => $name]));
            }

            return true;
        } catch (TransientWhatsAppException $e) {
            // Transient (rate limit / 5xx / network). We log it rather than
            // rethrowing: a queue retry re-runs the whole notification and would
            // re-send the other channels (SMS/push) too, causing duplicates.
            // Per-channel retry is future work (channel-isolated jobs).
            Log::warning('[WA] transient template failure (not retried to avoid multi-channel duplicates).', [
                'provider'   => $provider,
                'template'   => $name,
                'msg'        => $e->getMessage(),
                'fbtrace_id' => $e->fbtraceId(),
            ]);
            $this->logDeliverability($notifiable, $notification, $school, $rendered->body, 'failed', 'transient: ' . $e->getMessage());

            return true;
        }
    }

    /**
     * Communication Wallet platform path: charge the wallet and send via the
     * superadmin Meta config + approved platform template.
     *
     * @return bool true if handled here (sent, or deliberately skipped on
     *              no-balance), so the caller must NOT fall through; false if the
     *              platform path doesn't apply (not opted in / unconfigured / no
     *              approved template) and the normal flow should continue.
     */
    private function trySendViaPlatformWallet($notifiable, Notification $notification, $school, string $to): bool
    {
        $wallet = $school->commsWallet;
        if (!$wallet || !$wallet->usesPlatform('whatsapp')) {
            return false; // not opted in
        }

        $platformCfg = app(PlatformCommsConfig::class)->meta();
        if (!$platformCfg) {
            Log::warning('[WA] platform wallet path selected but platform Meta is not configured.', ['school_id' => $school->id]);
            return false;
        }

        if (!method_exists($notification, 'platformWhatsAppRenderedTemplate')) {
            return false;
        }
        $rendered = $notification->platformWhatsAppRenderedTemplate();
        if (!$rendered instanceof RenderedTemplate || !$rendered->isMetaTemplate()) {
            // No superadmin-approved Meta template for this type → cannot use platform path.
            return false;
        }

        $walletService = app(CommsWalletService::class);
        $category = $rendered->template->category;

        // Log first so the debit can reference the row (idempotency key).
        $log = $this->writeDeliverabilityLog($notifiable, $notification, $school, $rendered->body, 'pending', null);

        $debit = $walletService->debit(
            $school,
            'whatsapp',
            $category,
            CommsCreditTransaction::REF_DELIVERABILITY,
            $log?->id,
            \App\Services\Comms\DestinationResolver::countryFor($to)
        );
        if (!$debit) {
            // Insufficient balance / unpriced channel → skip + alert (handled).
            if ($log) {
                $log->update(['status' => 'failed', 'reason' => 'comms wallet: insufficient balance or no rate']);
            }
            Log::warning('[WA] platform wallet send skipped — insufficient balance or no rate.', ['school_id' => $school->id]);
            $walletService->maybeAlertLowBalance($school, true);
            return true;
        }

        $data = method_exists($notification, 'whatsAppTemplateData') ? $notification->whatsAppTemplateData() : [];
        $components = $rendered->metaComponentValues($data);

        $ok = false;
        try {
            $ok = app(MetaWhatsAppGateway::class)->sendTemplate(
                $platformCfg,
                $to,
                $rendered->template->meta_template_name,
                $rendered->template->meta_template_language ?: 'en',
                $components
            );
        } catch (TransientWhatsAppException $e) {
            // Not retried (per Phase 4 policy) → treat as non-delivery + refund.
            Log::warning('[WA] platform wallet transient failure (not retried).', ['school_id' => $school->id, 'msg' => $e->getMessage()]);
            $ok = false;
        }

        if ($ok) {
            if ($log) {
                $log->update(['status' => 'sent']);
            }
            event(new \Illuminate\Notifications\Events\NotificationSent($notifiable, $notification, 'whatsapp', ['provider' => 'platform_meta', 'template' => $rendered->template->meta_template_name]));
            $walletService->maybeAlertLowBalance($school);
        } else {
            // Refund policy: refund on any non-`sent` outcome.
            $walletService->refund($school, $debit, 'refund: platform WhatsApp send failed/non-delivery');
            if ($log) {
                $log->update(['status' => 'failed', 'reason' => 'platform meta send failed — refunded']);
            }
        }

        return true;
    }

    /**
     * Create a deliverability log row and return it (so its id can key a wallet
     * debit). Never throws.
     */
    private function writeDeliverabilityLog($notifiable, Notification $notification, $school, ?string $content, string $status, ?string $reason): ?NotificationDeliverabilityLog
    {
        try {
            return NotificationDeliverabilityLog::create([
                'school_id'          => $school->id ?? null,
                'notifiable_type'    => $notifiable ? get_class($notifiable) : null,
                'notifiable_id'      => $notifiable->id ?? null,
                'status'             => $status,
                'reason'             => $reason,
                'notification_class' => get_class($notification),
                'channel'            => 'whatsapp',
                'message_content'    => $content !== null ? mb_substr($content, 0, 1000) : null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('[WA] deliverability log write failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Persist a WhatsApp send outcome to notification_deliverability_logs.
     * Never throws — logging must not break sending.
     */
    private function logDeliverability($notifiable, Notification $notification, $school, ?string $content, string $status, ?string $reason = null): void
    {
        try {
            NotificationDeliverabilityLog::create([
                'school_id'          => $school->id ?? null,
                'notifiable_type'    => $notifiable ? get_class($notifiable) : null,
                'notifiable_id'      => $notifiable->id ?? null,
                'status'             => $status,
                'reason'             => $reason,
                'notification_class' => get_class($notification),
                'channel'            => 'whatsapp',
                'message_content'    => $content !== null ? mb_substr($content, 0, 1000) : null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('[WA] deliverability log write failed: ' . $e->getMessage());
        }
    }
}

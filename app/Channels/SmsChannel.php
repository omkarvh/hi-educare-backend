<?php

namespace App\Channels;

use Illuminate\Notifications\Notification;
use App\Models\CommsCreditTransaction;
use App\Models\NotificationDeliverabilityLog;
use App\Services\Comms\CommsWalletService;
use App\Services\Comms\PlatformCommsConfig;
use App\Services\Notifications\RenderedTemplate;
use App\Services\SmsGatewayManager;
use App\Services\SmsGateways\SmsGatewayRegistry;
use App\Services\SmsGateways\SmsMessage;
use Illuminate\Support\Facades\Log;

class SmsChannel
{
    /**
     * Send the given notification via SMS.
     *
     * Resolution order:
     *  1. School-level gateway — any registered provider the school configured
     *     with its own credentials (school.sms_enabled + School::smsProviderConfig)
     *  2. Platform-level default gateway (via SmsGatewayManager)
     *
     * The `platform_fallback` flag in toSms() data forces platform gateway (used by OTPs
     * for security — school gateway misconfiguration must never lock out logins).
     *
     * @param  mixed  $notifiable
     * @param  \Illuminate\Notifications\Notification  $notification
     * @return void
     */
    public function send($notifiable, Notification $notification)
    {
        // 1. Ensure the notification has a toSms method.
        if (!method_exists($notification, 'toSms')) {
            Log::warning('SMS skipped: Notification class is missing a toSms() method.', [
                'notification' => get_class($notification),
            ]);
            return;
        }

        // 2. Get the message data from the notification.
        $messageData = $notification->toSms($notifiable);

        if (empty($messageData['to']) || empty($messageData['message'])) {
            Log::warning("SMS skipped: toSms() returned empty 'to' or 'message'.", [
                'notification' => get_class($notification),
            ]);
            return;
        }

        // 3. Resolve the SMS gateway: school override → platform fallback.
        $school = $messageData['school'] ?? $notifiable->school ?? null;
        $isPlatformFallback = !empty($messageData['platform_fallback']);
        $smsGateway = null;
        $source = 'Platform';

        // 3a. Try the school's own gateway (unless platform_fallback is forced).
        // Any registered provider works here — smsProviderConfig() normalizes
        // legacy Custom-URL configs and returns null when incomplete.
        if (!$isPlatformFallback && $school && $school->sms_enabled) {
            $config = $school->smsProviderConfig();
            if ($config) {
                $gateway = SmsGatewayRegistry::make($config['provider'], $config['credentials']);
                if ($gateway) {
                    $smsGateway = $gateway;
                    $source = 'School';
                }
            }
        }

        // 3b. Fall back to platform-level default gateway.
        // Communication Wallet: when the school opted into the platform SMS path,
        // meter the send (debit wallet) and bind the approved platform DLT template.
        // Schools NOT opted in keep the existing free platform fallback unchanged.
        $commsResult = null;
        if (!$smsGateway) {
            // A school may reach this channel with the superadmin SMS flag OFF
            // when its own Custom gateway unlocked the toggle (School::canSendSms).
            // If that gateway turns out unusable here, do NOT silently fall back
            // to the platform gateway — platform SMS stays gated by the flag.
            // OTP platform_fallback sends are exempt (login security).
            if (!$isPlatformFallback && $school && !$school->sms_notifications_enabled) {
                Log::warning('SMS skipped: school custom gateway unavailable and platform SMS is disabled for this school.', [
                    'school_id'    => $school->id,
                    'notification' => get_class($notification),
                ]);
                return;
            }

            if (!$isPlatformFallback && $school) {
                $wallet = $school->commsWallet;
                if ($wallet && $wallet->usesPlatform('sms')) {
                    $commsResult = $this->chargePlatformSms($notifiable, $notification, $school, $messageData['to']);
                    if ($commsResult === false) {
                        Log::warning('[SMS] platform wallet send skipped — insufficient balance or no rate.', ['school_id' => $school->id]);
                        return; // skip + alert
                    }
                }
            }

            $smsGateway = (new SmsGatewayManager())->get();
            $source = 'Platform';
        }

        // 4. Abort if no gateway is available at either level.
        if (!$smsGateway) {
            Log::error("SMS failed: No school or platform SMS gateway configured.", [
                'school_id' => $school->id ?? null,
                'notification' => get_class($notification),
            ]);

            // Refund any wallet charge — nothing was sent.
            if (is_array($commsResult)) {
                app(CommsWalletService::class)->refund($school, $commsResult['debit'], 'refund: no platform SMS gateway available');
                if ($commsResult['log']) {
                    $commsResult['log']->update(['status' => 'failed', 'reason' => 'no platform SMS gateway']);
                }
            }
            return;
        }

        // 5. Send the message.
        // DLT template ID (India regulatory) is forwarded when the notification
        // supplies one. Every gateway receives the full SmsMessage, so per-message
        // DLT/sender bindings reach built-in providers too (MSG91 prefers the
        // message-level template over its stored default; CustomGateway injects
        // them into its URL placeholders).
        $dltTemplateId = (string) ($messageData['dlt_template_id'] ?? '');
        $dltPeId       = (string) ($messageData['dlt_pe_id'] ?? '');
        $senderId      = (string) ($messageData['sender_id'] ?? '');
        $message       = $messageData['message'];

        if (is_array($commsResult) && $commsResult['rendered'] instanceof RenderedTemplate) {
            // Platform wallet path: use the superadmin-approved platform template
            // body + DLT binding (DLT requires exact approved wording/sender).
            $rt = $commsResult['rendered'];
            $platformDlt   = app(PlatformCommsConfig::class)->dlt();
            $message       = $rt->body;
            $dltTemplateId = (string) ($rt->template->dlt_template_id ?? $dltTemplateId);
            $dltPeId       = $platformDlt['pe_id'] !== '' ? $platformDlt['pe_id'] : (string) ($rt->template->dlt_pe_id ?? '');
            $senderId      = $platformDlt['sender_id'] !== '' ? $platformDlt['sender_id'] : (string) ($rt->template->sender_id ?? '');
        } elseif (($dltTemplateId === '' || $dltPeId === '' || $senderId === '')
            && method_exists($notification, 'smsRenderedTemplate')) {
            // Auto-fill the DLT binding from the resolved SMS template when toSms()
            // didn't supply it explicitly — keeps the wired notification classes
            // unchanged. CustomGateway injects these into its URL placeholders;
            // platform gateways ignore the extra arguments.
            if ($rt = $notification->smsRenderedTemplate()) {
                $dltTemplateId = $dltTemplateId !== '' ? $dltTemplateId : (string) ($rt->template->dlt_template_id ?? '');
                $dltPeId       = $dltPeId !== ''       ? $dltPeId       : (string) ($rt->template->dlt_pe_id ?? '');
                $senderId      = $senderId !== ''      ? $senderId      : (string) ($rt->template->sender_id ?? '');
            }
        }

        $result = $smsGateway->send(new SmsMessage(
            to: $messageData['to'],
            body: $message,
            dltTemplateId: $dltTemplateId,
            dltPeId: $dltPeId,
            senderId: $senderId,
        ));

        if ($result->ok) {
            Log::info("SMS sent via {$source} gateway to {$messageData['to']}.");
            if (is_array($commsResult)) {
                if ($commsResult['log']) {
                    // provider_message_id is the handle DLR webhooks match on
                    // (SmsDlrController) — it upgrades this row to 'delivered'
                    // or fails it and refunds the debit.
                    $commsResult['log']->update([
                        'status'              => 'sent',
                        'provider_message_id' => $result->providerMessageId,
                    ]);
                }
                app(CommsWalletService::class)->maybeAlertLowBalance($school);
            }
            event(new \Illuminate\Notifications\Events\NotificationSent(
                $notifiable, $notification, 'sms', $messageData
            ));
        } else {
            Log::error("SMS failed via {$source} gateway.", [
                'gateway' => get_class($smsGateway),
                'to'      => $messageData['to'],
                'error'   => $result->error,
                'raw'     => $result->raw !== null ? mb_substr($result->raw, 0, 300) : null,
            ]);

            // Refund policy: refund the wallet on any non-delivered platform send.
            if (is_array($commsResult)) {
                app(CommsWalletService::class)->refund($school, $commsResult['debit'], 'refund: platform SMS send failed/non-delivery');
                if ($commsResult['log']) {
                    $commsResult['log']->update(['status' => 'failed', 'reason' => 'platform SMS send failed — refunded']);
                }
            }
        }
    }

    /**
     * Charge the Communication Wallet for one platform SMS and resolve the approved
     * platform DLT template. Creates a pending deliverability log first so the debit
     * can reference it (idempotency). The recipient number prices the send per
     * destination country (local-format numbers get the default rate).
     *
     * @return array{debit:CommsCreditTransaction, rendered:?RenderedTemplate, log:?NotificationDeliverabilityLog}|false
     *         the charge context on success; false when the wallet can't afford it.
     */
    private function chargePlatformSms($notifiable, Notification $notification, $school, string $to)
    {
        $rendered = method_exists($notification, 'platformSmsRenderedTemplate')
            ? $notification->platformSmsRenderedTemplate()
            : null;
        $category = $rendered instanceof RenderedTemplate ? $rendered->template->category : null;

        $log = $this->writeDeliverabilityLog(
            $notifiable,
            $notification,
            $school,
            $rendered instanceof RenderedTemplate ? $rendered->body : ($notification->toSms($notifiable)['message'] ?? null),
            'pending'
        );

        $debit = app(CommsWalletService::class)->debit(
            $school,
            'sms',
            $category,
            CommsCreditTransaction::REF_DELIVERABILITY,
            $log?->id,
            \App\Services\Comms\DestinationResolver::countryFor($to)
        );

        if (!$debit) {
            if ($log) {
                $log->update(['status' => 'failed', 'reason' => 'comms wallet: insufficient balance or no rate']);
            }
            app(CommsWalletService::class)->maybeAlertLowBalance($school, true);
            return false;
        }

        return ['debit' => $debit, 'rendered' => $rendered instanceof RenderedTemplate ? $rendered : null, 'log' => $log];
    }

    /**
     * Create a pending SMS deliverability log row and return it. Never throws.
     */
    private function writeDeliverabilityLog($notifiable, Notification $notification, $school, ?string $content, string $status): ?NotificationDeliverabilityLog
    {
        try {
            return NotificationDeliverabilityLog::create([
                'school_id'          => $school->id ?? null,
                'notifiable_type'    => $notifiable ? get_class($notifiable) : null,
                'notifiable_id'      => $notifiable->id ?? null,
                'status'             => $status,
                'notification_class' => get_class($notification),
                'channel'            => 'sms',
                'message_content'    => $content !== null ? mb_substr($content, 0, 1000) : null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('[SMS] deliverability log write failed: ' . $e->getMessage());
            return null;
        }
    }
}

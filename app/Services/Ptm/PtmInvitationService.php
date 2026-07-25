<?php

declare(strict_types=1);

namespace App\Services\Ptm;

use App\Models\PtmMeeting;
use App\Models\School;
use App\Notifications\PtmScheduledNotification;
use App\Services\Comms\CommsWalletService;
use Illuminate\Support\Facades\Cache;

/**
 * Cost preview + hard-blocked batch send for PTM guardian invitations.
 *
 * Hard-block policy (per project decision): the whole batch is refused unless the
 * wallet covers the full estimated cost — no partial paid sends. The estimate uses
 * each channel's conservative per-channel fallback rate so it can never
 * under-estimate what the per-message debits will actually charge.
 */
class PtmInvitationService
{
    public function __construct(private CommsWalletService $wallet)
    {
    }

    /**
     * Build the cost/affordability preview for the guardians not yet notified.
     *
     * @return array{
     *   pending:int, already_notified:int, phone_recipients:int,
     *   channels:array<string,float>, per_recipient:float, total:float,
     *   balance:float, currency:string, affordable:bool, sendable:bool, reason:?string
     * }
     */
    public function preview(PtmMeeting $meeting): array
    {
        $school = $meeting->school;
        $wallet = $this->wallet->getOrCreateWallet($school);

        $pending = $meeting->invitations()->whereNull('notified_at')->count();
        $alreadyNotified = $meeting->invitations()->whereNotNull('notified_at')->count();
        $phoneRecipients = $meeting->invitations()->whereNull('notified_at')->whereNotNull('guardian_phone')->count();

        $settings = $this->settings($school);
        $channels = $this->walletBilledChannels($meeting, $settings);
        $perRecipient = round(array_sum($channels), 2);
        $total = round($perRecipient * $phoneRecipients, 2);
        $balance = (float) $wallet->balance;

        [$sendable, $reason] = $this->sendability($meeting, $settings, $pending);
        $affordable = $total <= $balance;

        return [
            'pending'          => $pending,
            'already_notified' => $alreadyNotified,
            'phone_recipients' => $phoneRecipients,
            'channels'         => $channels,
            'per_recipient'    => $perRecipient,
            'total'            => $total,
            'balance'          => $balance,
            'currency'         => $wallet->currency ?: platform_currency_code(),
            'affordable'       => $affordable,
            'sendable'         => $sendable && $affordable,
            'reason'           => !$sendable ? $reason : (!$affordable ? 'insufficient_balance' : null),
        ];
    }

    /**
     * Dispatch invitations to every not-yet-notified guardian, but only if the
     * full batch is affordable. Returns the outcome for flash messaging.
     *
     * Serialized per-meeting with an atomic lock so two concurrent "Send" clicks
     * can't both pass the affordability gate and double-dispatch the batch. The
     * lock plus the `notified_at IS NULL` claim makes the send idempotent.
     *
     * @return array{blocked:bool, sent:int, reason:?string, total:float, currency:string}
     */
    public function send(PtmMeeting $meeting): array
    {
        $lock = Cache::lock("ptm_send_{$meeting->id}", 60);

        if (!$lock->get()) {
            return [
                'blocked'  => true,
                'sent'     => 0,
                'reason'   => 'send_in_progress',
                'total'    => 0.0,
                'currency' => $this->wallet->getOrCreateWallet($meeting->school)->currency ?: platform_currency_code(),
            ];
        }

        try {
            return $this->dispatchBatch($meeting);
        } finally {
            $lock->release();
        }
    }

    private function dispatchBatch(PtmMeeting $meeting): array
    {
        $preview = $this->preview($meeting);

        if (!$preview['sendable']) {
            return [
                'blocked'  => true,
                'sent'     => 0,
                'reason'   => $preview['reason'],
                'total'    => $preview['total'],
                'currency' => $preview['currency'],
            ];
        }

        $sent = 0;
        $meeting->invitations()
            ->whereNull('notified_at')
            ->with('student')
            ->chunkById(200, function ($invitations) use (&$sent) {
                foreach ($invitations as $invitation) {
                    $notifiable = $invitation->student;
                    if (!$notifiable) {
                        continue;
                    }
                    $invitation->setRelation('meeting', $invitation->meeting); // hydrate for the notification
                    $notifiable->notify(new PtmScheduledNotification($invitation));

                    $invitation->update([
                        'notified_at'         => now(),
                        'notification_status' => 'sent',
                    ]);
                    $sent++;
                }
            });

        if (in_array($meeting->status, ['draft', 'scheduled'], true)) {
            $meeting->update(['status' => 'notified']);
        }

        return [
            'blocked'  => false,
            'sent'     => $sent,
            'reason'   => null,
            'total'    => $preview['total'],
            'currency' => $preview['currency'],
        ];
    }

    // ------------------------------------------------------------------

    private function settings(School $school)
    {
        return $school->notificationSettings()
            ->whereHas('type', fn ($q) => $q->where('name', 'ptm_scheduled'))
            ->first();
    }

    /**
     * Channels whose sends will debit the wallet for this meeting, mapped to the
     * conservative per-message rate. Mirrors the platform-path decision in
     * {@see \App\Channels\SmsChannel} / {@see \App\Channels\WhatsAppChannel}.
     *
     * @return array<string,float>
     */
    private function walletBilledChannels(PtmMeeting $meeting, $settings): array
    {
        if (!$settings) {
            return [];
        }

        $school = $meeting->school;
        $wallet = $this->wallet->getOrCreateWallet($school);
        $channels = [];

        if ($settings->send_whatsapp && $school->whatsapp_enabled
            && $wallet->usesPlatform('whatsapp') && !$this->hasOwnWhatsAppGateway($school)) {
            $rate = $this->wallet->rateFor('whatsapp', null);
            if ($rate !== null) {
                $channels['whatsapp'] = $rate;
            }
        }

        if ($settings->send_sms && $school->canSendSms()
            && $wallet->usesPlatform('sms') && !$this->hasOwnSmsGateway($school)) {
            $rate = $this->wallet->rateFor('sms', null);
            if ($rate !== null) {
                $channels['sms'] = $rate;
            }
        }

        return $channels;
    }

    private function hasOwnSmsGateway(School $school): bool
    {
        // Delegates to the model so the check stays in step with the
        // provider-aware config shape ({provider, credentials} or legacy URL).
        return $school->hasOwnSmsGateway();
    }

    private function hasOwnWhatsAppGateway(School $school): bool
    {
        // Delegates to the model so the check stays in step with the
        // provider-aware config shape ({provider, credentials} or legacy flat).
        return $school->hasOwnWhatsAppGateway();
    }

    /**
     * @return array{0:bool,1:?string}  [sendable, reason]
     */
    private function sendability(PtmMeeting $meeting, $settings, int $pending): array
    {
        // Never spend the wallet on a meeting that's been closed out.
        if (in_array($meeting->status, ['cancelled', 'completed'], true)) {
            return [false, 'meeting_closed'];
        }
        if (!$settings) {
            return [false, 'not_configured'];
        }
        if ($pending < 1) {
            return [false, 'no_pending_recipients'];
        }

        $school = $meeting->school;
        $anyChannel = ($settings->send_email && $school->canSendEmail())
            || ($settings->send_sms && $school->canSendSms())
            || ($settings->send_whatsapp && $school->whatsapp_enabled)
            || ($settings->send_push && $school->fcm_enabled);

        if (!$anyChannel) {
            return [false, 'no_channel_enabled'];
        }

        return [true, null];
    }
}

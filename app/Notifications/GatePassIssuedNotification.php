<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Channels\FcmChannel;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Models\GatePass;
use App\Models\School;
use App\Models\Student;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * "A gate pass has been approved for your child."
 *
 * Sent when a pass reaches `approved`, not when it is first created: a pending pass
 * is not yet something a parent can act on, and telling them about one that is then
 * rejected is worse than saying nothing.
 *
 * Routed through the standard channel stack so the per-school matrix toggles,
 * templates and DLT ids all apply — see BusProximityNotification for the pattern.
 */
class GatePassIssuedNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public GatePass $pass;
    public ?Student $student;
    public $school;
    public $settings;

    public function __construct(GatePass $pass)
    {
        $this->pass = $pass;
        $this->student = $pass->student;
        $this->school = School::withoutGlobalScopes()->find($pass->school_id);

        $this->settings = $this->school?->notificationSettings()
            ->whereHas('type', fn ($q) => $q->where('name', 'gate_pass_issued'))
            ->first();
    }

    /** Channels gated on the per-type matrix toggles; no settings row sends nothing. */
    public function via($notifiable)
    {
        $s = $this->settings;
        if (! $s || ! $this->school) {
            return [];
        }

        $channels = [];
        if ($s->send_email && $this->school->canSendEmail()) {
            $channels[] = 'mail';
        }
        if ($s->send_sms && $this->school->canSendSms()) {
            $channels[] = SmsChannel::class;
        }
        if ($s->send_whatsapp && $this->school->whatsapp_enabled) {
            $channels[] = WhatsAppChannel::class;
        }
        if ($s->send_push && $this->school->fcm_enabled) {
            $channels[] = FcmChannel::class;
        }

        return $channels;
    }

    protected function notificationTypeName(): string
    {
        return 'gate_pass_issued';
    }

    protected function templateData(): array
    {
        return [
            'student_name' => $this->studentName(),
            'class_name' => $this->className(),
            'pass_no' => $this->pass->pass_no,
            'reason' => $this->pass->reasonLabel(),
            'exit_time' => $this->pass->exit_expected_at?->format('h:i A') ?? '',
            'escort_name' => $this->pass->escort_name ?? '',
            'escort_relation' => $this->pass->escort_relation ?? '',
            'school_name' => $this->school->name,
            'school_short_name' => $this->school->short_name,
        ];
    }

    private function legacyMessage(): string
    {
        $msg = "Gate pass {$this->pass->pass_no} approved for {$this->studentName()}"
            . ($this->className() !== '' ? " ({$this->className()})" : '')
            . '. Reason: ' . $this->pass->reasonLabel() . '.';

        if ($time = $this->pass->exit_expected_at?->format('h:i A')) {
            $msg .= " Expected to leave at {$time}.";
        }

        if ($this->pass->escort_name) {
            $msg .= " To be collected by {$this->pass->escort_name}"
                . ($this->pass->escort_relation ? " ({$this->pass->escort_relation})" : '') . '.';
        }

        return $msg;
    }

    private function studentName(): string
    {
        return $this->student?->full_name ?: 'Your child';
    }

    private function className(): string
    {
        return trim(($this->pass->schoolClass?->name ?? '') . ' ' . ($this->pass->section?->name ?? ''));
    }

    private function parentPhone(): ?string
    {
        return $this->student?->father_phone
            ?? $this->student?->mother_phone
            ?? $this->student?->guardian_phone;
    }

    public function toMail($notifiable)
    {
        $this->applySchoolSmtp($this->school);

        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }

        return (new MailMessage)
            ->subject('Gate Pass Approved — ' . $this->school->name)
            ->line($this->legacyMessage());
    }

    public function toSms($notifiable)
    {
        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $this->parentPhone(), 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        return ['to' => $this->parentPhone(), 'message' => $this->legacyMessage(), 'school' => $this->school];
    }

    public function toWhatsApp($notifiable)
    {
        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $this->parentPhone(), 'message' => $t->body];
        }

        return ['school' => $this->school, 'to' => $this->parentPhone(), 'message' => $this->legacyMessage()];
    }

    public function toFcm($notifiable)
    {
        $data = [
            'type' => 'gate_pass_issued',
            'gate_pass_id' => (string) $this->pass->id,
            'student_id' => (string) ($this->student?->id ?? ''),
        ];

        if ($t = $this->renderTemplate('push')) {
            return [
                'school' => $this->school,
                'title' => $t->subject ?: 'Gate Pass Approved',
                'body' => $t->body,
                'data' => $data,
            ];
        }

        return [
            'school' => $this->school,
            'title' => 'Gate Pass Approved',
            'body' => $this->legacyMessage(),
            'data' => $data,
        ];
    }
}

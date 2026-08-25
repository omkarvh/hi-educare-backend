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
 * "Your child has left the campus" / "…is back on campus."
 *
 * This is the one that matters. A parent learning at 11:42 that their child was
 * handed to a named adult is the difference between a safeguarding system and office
 * paperwork nobody outside the office ever sees.
 *
 * Both legs share one notification type (`gate_pass_exit`) on purpose: a school that
 * wants the exit alert wants the return alert too, and two toggles for one journey
 * would just be a way to end up with half of it.
 */
class GatePassMovementNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public const OUT = 'out';
    public const IN = 'in';

    public GatePass $pass;
    public string $direction;
    public ?Student $student;
    public $school;
    public $settings;

    public function __construct(GatePass $pass, string $direction = self::OUT)
    {
        $this->pass = $pass;
        $this->direction = $direction;
        $this->student = $pass->student;
        $this->school = School::withoutGlobalScopes()->find($pass->school_id);

        $this->settings = $this->school?->notificationSettings()
            ->whereHas('type', fn ($q) => $q->where('name', 'gate_pass_exit'))
            ->first();
    }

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
        return 'gate_pass_exit';
    }

    protected function templateData(): array
    {
        return [
            'student_name' => $this->studentName(),
            'class_name' => $this->className(),
            'pass_no' => $this->pass->pass_no,
            'reason' => $this->pass->reasonLabel(),
            'direction' => $this->direction,
            'time' => $this->time(),
            'escort_name' => $this->pass->escort_name ?? '',
            'escort_relation' => $this->pass->escort_relation ?? '',
            'gate_name' => $this->pass->gate_name ?? '',
            'school_name' => $this->school->name,
            'school_short_name' => $this->school->short_name,
        ];
    }

    private function isOut(): bool
    {
        return $this->direction === self::OUT;
    }

    private function time(): string
    {
        return ($this->isOut() ? $this->pass->gate_out_at : $this->pass->gate_in_at)?->format('h:i A') ?? '';
    }

    private function legacyMessage(): string
    {
        $name = $this->studentName();
        $time = $this->time();

        if (! $this->isOut()) {
            return "{$name} is back on campus" . ($time !== '' ? " at {$time}" : '') . '.';
        }

        $msg = "{$name} left school" . ($time !== '' ? " at {$time}" : '');

        if ($this->pass->escort_name) {
            $msg .= ", collected by {$this->pass->escort_name}"
                . ($this->pass->escort_relation ? " ({$this->pass->escort_relation})" : '');
        }

        return $msg . '.';
    }

    private function title(): string
    {
        return $this->isOut() ? 'Child Left School' : 'Back on Campus';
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
            ->subject($this->title() . ' — ' . $this->school->name)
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
            'type' => 'gate_pass_exit',
            'direction' => $this->direction,
            'gate_pass_id' => (string) $this->pass->id,
            'student_id' => (string) ($this->student?->id ?? ''),
        ];

        if ($t = $this->renderTemplate('push')) {
            return [
                'school' => $this->school,
                'title' => $t->subject ?: $this->title(),
                'body' => $t->body,
                'data' => $data,
            ];
        }

        return [
            'school' => $this->school,
            'title' => $this->title(),
            'body' => $this->legacyMessage(),
            'data' => $data,
        ];
    }
}

<?php

namespace App\Notifications;

use App\Channels\FcmChannel;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Models\PtmInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/**
 * Invitation sent to a guardian when a PTM is scheduled. Routes through the same
 * channel stack as every other school notification (SMS/WhatsApp meter the
 * Communication Wallet; email/push are free). Mirrors
 * {@see BehaviourIncidentAssignedNotification}.
 */
class PtmScheduledNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public $invitation;
    public $meeting;
    public $student;
    public $school;
    public $settings;

    public function __construct(PtmInvitation $invitation)
    {
        $this->invitation = $invitation;
        $this->meeting = $invitation->meeting;
        $this->student = $invitation->student;
        $this->school = $invitation->school ?? $this->meeting->school;

        $this->settings = $this->school->notificationSettings()
            ->whereHas('type', fn ($q) => $q->where('name', 'ptm_scheduled'))
            ->first();
    }

    public function via($notifiable)
    {
        $channels = [];
        if (!$this->settings) {
            return [];
        }

        if ($this->settings->send_email && $this->school->canSendEmail()) {
            $channels[] = 'mail';
        }
        if ($this->settings->send_sms && $this->school->canSendSms()) {
            $channels[] = SmsChannel::class;
        }
        if ($this->settings->send_whatsapp && $this->school->whatsapp_enabled) {
            $channels[] = WhatsAppChannel::class;
        }
        if ($this->settings->send_push && $this->school->fcm_enabled) {
            $channels[] = FcmChannel::class;
        }

        return $channels;
    }

    protected function notificationTypeName(): string
    {
        return 'ptm_scheduled';
    }

    protected function templateData(): array
    {
        return [
            'student_name'      => $this->student->first_name ?? 'Student',
            'student_full_name' => trim(($this->student->first_name ?? '') . ' ' . ($this->student->last_name ?? '')),
            'meeting_title'     => $this->meeting->title,
            'meeting_date'      => optional($this->meeting->meeting_date)->format('d M, Y'),
            'meeting_time'      => $this->meetingTime(),
            'venue'             => $this->meetingPlace(),
            'mode'              => ucfirst(str_replace('_', ' ', $this->meeting->mode)),
            'class_name'        => $this->meeting->schoolClass->name ?? '',
            'school_name'       => $this->school->name,
            'school_short_name' => $this->school->short_name,
        ];
    }

    public function toMail($notifiable)
    {
        $this->applySchoolSmtp($this->school);

        // Superadmin-editable email template (platform default) takes over when active.
        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }

        return (new MailMessage)
            ->subject("Parent–Teacher Meeting: {$this->meeting->title}")
            ->greeting('Dear Parent/Guardian,')
            ->line("You are invited to a Parent–Teacher Meeting for {$this->student->first_name}.")
            ->line("**Meeting:** {$this->meeting->title}")
            ->line('**Date:** ' . optional($this->meeting->meeting_date)->format('d M, Y'))
            ->line('**Time:** ' . $this->meetingTime())
            ->line('**' . ($this->meeting->mode === 'online' ? 'Link' : 'Venue') . ':** ' . $this->meetingPlace())
            ->line('We look forward to meeting you.')
            ->line("- {$this->school->name}");
    }

    public function toSms($notifiable)
    {
        $phone = $this->getPhoneNumber($notifiable);

        if ($t = $this->renderTemplate('sms')) {
            return ['to' => $phone, 'message' => $t->body, 'dlt_template_id' => $t->dltTemplateId(), 'school' => $this->school];
        }

        $msg = "PTM: You are invited to '{$this->meeting->title}' for {$this->student->first_name} on "
            . optional($this->meeting->meeting_date)->format('d-m-Y') . " at {$this->meetingTime()}. "
            . "{$this->meetingPlace()}. - {$this->school->short_name}";

        return ['to' => $phone, 'message' => $msg, 'school' => $this->school];
    }

    public function toWhatsApp($notifiable)
    {
        $phone = $this->getPhoneNumber($notifiable);

        if ($t = $this->renderTemplate('whatsapp')) {
            return ['school' => $this->school, 'to' => $phone, 'message' => $t->body];
        }

        $placeLabel = $this->meeting->mode === 'online' ? '🔗 *Link:*' : '📍 *Venue:*';
        $msg = "🤝 *Parent–Teacher Meeting*\n\n"
            . "Dear Parent/Guardian,\nYou are invited to a PTM for *" . trim(($this->student->first_name ?? '') . ' ' . ($this->student->last_name ?? '')) . "*.\n\n"
            . "📋 *Meeting:* {$this->meeting->title}\n"
            . '📅 *Date:* ' . optional($this->meeting->meeting_date)->format('d M, Y') . "\n"
            . "⏰ *Time:* {$this->meetingTime()}\n"
            . "{$placeLabel} {$this->meetingPlace()}\n\n"
            . "We look forward to meeting you.\n- {$this->school->name}";

        return ['school' => $this->school, 'to' => $phone, 'message' => $msg];
    }

    public function toFcm($notifiable)
    {
        if ($t = $this->renderTemplate('push')) {
            return [
                'school' => $this->school,
                'title'  => $t->subject ?: '🤝 Parent–Teacher Meeting',
                'body'   => $t->body,
                'data'   => $this->fcmData(),
            ];
        }

        return [
            'school' => $this->school,
            'title'  => '🤝 Parent–Teacher Meeting',
            'body'   => "{$this->meeting->title} on " . optional($this->meeting->meeting_date)->format('d M') . " at {$this->meetingTime()}.",
            'data'   => $this->fcmData(),
        ];
    }

    private function fcmData(): array
    {
        return [
            'type'       => 'ptm_scheduled',
            'meeting_id' => (string) $this->meeting->id,
            'student_id' => (string) ($this->student->id ?? ''),
        ];
    }

    private function meetingTime(): string
    {
        return $this->meeting->start_time
            ? Carbon::parse($this->meeting->start_time)->format('h:i A')
            : 'as scheduled';
    }

    private function meetingPlace(): string
    {
        if ($this->meeting->mode === 'online') {
            return $this->meeting->online_link ?: 'Online (link to follow)';
        }

        return $this->meeting->venue ?: 'School campus';
    }

    /**
     * Resolve the best phone for the notifiable. Prefer the snapshotted guardian
     * phone on the invitation so it matches what the admin saw on the roster.
     */
    private function getPhoneNumber($notifiable)
    {
        if (!empty($this->invitation->guardian_phone)) {
            return $this->invitation->guardian_phone;
        }

        if (method_exists($notifiable, 'routeNotificationForSms')) {
            return $notifiable->routeNotificationForSms($this);
        }

        return $this->student->father_phone ?? $this->student->guardian_phone ?? null;
    }
}

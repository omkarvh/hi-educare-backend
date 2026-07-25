<?php

namespace App\Notifications;

use App\Models\ProximityAlert;
use App\Models\Student;
use App\Models\School;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App\Channels\SmsChannel;
use App\Channels\WhatsAppChannel;
use App\Channels\FcmChannel;

/**
 * Parent-facing "school bus approaching" alert.
 *
 * Previously the bus alert was sent by SendProximityAlert via ad-hoc Http/Mail
 * calls (with a no-op SMS placeholder). This class routes the same alert through
 * the standard channel stack (SmsChannel/WhatsAppChannel/FcmChannel) so SMS now
 * actually sends through the school's gateway, and the message is template-driven
 * with a legacy fallback identical to the old hardcoded string.
 */
class BusProximityNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp, \App\Traits\RendersNotificationTemplates;

    public ProximityAlert $alert;
    public ?Student $student;
    public $school;
    public $settings;

    public function __construct(ProximityAlert $alert)
    {
        $this->alert   = $alert;
        $this->student = $alert->student;
        $this->school  = School::find($this->student->school_id ?? null);

        // Per-type matrix toggles for 'bus_proximity_alert'.
        $this->settings = $this->school?->notificationSettings()
            ->whereHas('type', fn($q) => $q->where('name', 'bus_proximity_alert'))
            ->first();
    }

    /**
     * Channels gated on the per-type matrix toggles. With no settings row the
     * alert sends nothing — matching SendProximityAlert's original `if (!$setting)
     * return;` guard, so behaviour is unchanged for unconfigured schools.
     */
    public function via($notifiable)
    {
        $s = $this->settings;
        if (!$s || !$this->school) {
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
        return 'bus_proximity_alert';
    }

    protected function templateData(): array
    {
        return [
            'student_name'      => trim($this->student->first_name . ' ' . $this->student->last_name),
            'vehicle_number'    => $this->alert->vehicle->vehicle_number ?? '',
            'stop_name'         => $this->alert->routeStop->name ?? '',
            'distance'          => (string) round($this->alert->distance_km, 1),
            'school_name'       => $this->school->name,
            'school_short_name' => $this->school->short_name,
        ];
    }

    /**
     * The original hardcoded message — used as the legacy fallback for every
     * channel when no active template resolves.
     */
    private function legacyMessage(): string
    {
        $vehicle = $this->alert->vehicle->vehicle_number ?? '';
        $stop    = $this->alert->routeStop->name ?? '';

        return "🚌 Bus Alert: {$vehicle} is approximately " . round($this->alert->distance_km, 1) .
               " km from {$stop}. " .
               "Student: " . trim($this->student->first_name . ' ' . $this->student->last_name) . ". " .
               "Expected arrival shortly.";
    }

    private function parentPhone(): ?string
    {
        return $this->student->father_phone
            ?? $this->student->mother_phone
            ?? $this->student->guardian_phone;
    }

    public function toMail($notifiable)
    {
        $this->applySchoolSmtp($this->school);

        // Superadmin-editable email template (platform default) takes over when active.
        if ($templated = $this->templatedMailMessage()) {
            return $templated;
        }

        return (new MailMessage)
            ->subject('🚌 School Bus Approaching — ' . $this->school->name)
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
        if ($t = $this->renderTemplate('push')) {
            return [
                'school' => $this->school,
                'title'  => $t->subject ?: '🚌 Bus Approaching',
                'body'   => $t->body,
                'data'   => ['type' => 'bus_proximity_alert', 'student_id' => (string) $this->student->id],
            ];
        }

        return [
            'school' => $this->school,
            'title'  => '🚌 Bus Approaching',
            'body'   => $this->legacyMessage(),
            'data'   => ['type' => 'bus_proximity_alert', 'student_id' => (string) $this->student->id],
        ];
    }
}

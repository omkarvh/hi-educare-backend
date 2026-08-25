<?php

namespace App\Notifications;

use App\Channels\FcmChannel;
use App\Channels\SmsChannel;
use App\Models\Survey\Survey;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Sent when a survey is published, to each newly-invited recipient. Mirrors
 * NewNoticeNotification: 'database' always (in-app Notification Center), plus
 * mail / SMS / FCM only when the school's channels allow it — so bulk sends
 * respect the school's gateway availability and the mail circuit breaker.
 *
 * The link points at the respondent's "My Surveys" inbox rather than a
 * per-user token URL, so one notification body serves every recipient.
 */
class SurveyPublishedNotification extends Notification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp;

    public Survey $survey;
    public $school;

    public function __construct(Survey $survey)
    {
        $this->survey = $survey;
        $this->school = $survey->school;
    }

    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if ($this->school && $this->school->canSendEmail()) {
            $channels[] = 'mail';
        }
        if ($this->school && $this->school->canSendSms()) {
            $channels[] = SmsChannel::class;
        }
        if ($this->school && $this->school->fcm_enabled) {
            $channels[] = FcmChannel::class;
        }

        return $channels;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'      => 'new_survey',
            'title'     => 'New ' . $this->survey->kind->label() . ': ' . $this->survey->title,
            'body'      => $this->survey->description
                ? Str::limit(strip_tags($this->survey->description), 140)
                : 'You have been invited to respond.',
            'icon'      => 'poll',
            'survey_id' => $this->survey->id,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->applySchoolSmtp($this->school);

        $mail = (new MailMessage)
            ->subject('You are invited: ' . $this->survey->title)
            ->greeting('Hello,')
            ->line('You have been invited to respond to a ' . strtolower($this->survey->kind->label()) . ': **' . $this->survey->title . '**.');

        if ($this->survey->closes_at) {
            $mail->line('Please respond before ' . $this->survey->closes_at->format('d M, Y'));
        }

        return $mail
            ->action('Respond now', route('school.survey.mine'))
            ->line('Thank you for your feedback.');
    }

    public function toSms($notifiable): array
    {
        $schoolName = $this->school->name ?? 'School';

        return [
            'to'      => $notifiable->phone,
            'message' => "{$schoolName}: You have a new survey \"{$this->survey->title}\". Please open the app to respond.",
        ];
    }

    public function toFcm($notifiable)
    {
        return [
            'school' => $this->school,
            'title'  => "📊 New survey: {$this->survey->title}",
            'body'   => 'You have been invited to respond. Tap to open.',
            'data'   => [
                'type'      => 'new_survey',
                'survey_id' => (string) $this->survey->id,
            ],
        ];
    }
}

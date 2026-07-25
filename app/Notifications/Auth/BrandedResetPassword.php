<?php

namespace App\Notifications\Auth;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Support\Facades\Lang;

class BrandedResetPassword extends ResetPasswordNotification implements ShouldQueue
{
    use Queueable, \App\Traits\AppliesSchoolSmtp;

    public $school;

    public function __construct($token)
    {
        parent::__construct($token);
    }
    public function toMail($notifiable)
    {
        $this->school = $notifiable->school;

        // Re-apply school-specific SMTP settings
        if ($this->school) {
            $this->applySchoolSmtp($this->school);
        }

        $schoolName = $this->school ? $this->school->name : config('app.name');

        $message = (new MailMessage)
            ->subject(Lang::get(':school - Reset Password Notification', ['school' => $schoolName]))
            ->greeting(Lang::get('Hello!'))
            ->line(Lang::get('You are receiving this email because we received a password reset request for your account at :school.', ['school' => $schoolName]))
            ->action(Lang::get('Reset Password'), $this->resetUrl($notifiable))
            ->line(Lang::get('This password reset link will expire in :count minutes.', ['count' => config('auth.passwords.' . config('auth.defaults.passwords') . '.expire')]))
            ->line(Lang::get('If you did not request a password reset, no further action is required.'))
            ->salutation(Lang::get('Regards,') . "\n" . $schoolName);

        // If school has a logo, we could potentially pass it to a custom template, 
        // but for now, we'll just use the school name in the standard template.

        return $message;
    }
}

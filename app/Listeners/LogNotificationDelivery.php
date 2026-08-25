<?php

namespace App\Listeners;

use Illuminate\Notifications\Events\NotificationSent;
use App\Models\NotificationDeliverabilityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class LogNotificationDelivery
{
    /**
     * Handle the event.
     */
    public function handle(NotificationSent $event): void
    {
        $notifiable = $event->notifiable;

        // Not every notifiable is a school-scoped Eloquent model. Spatie's backup
        // Notifiable and Laravel's AnonymousNotifiable (Notification::route(...))
        // are plain objects with no primary key, so they can never produce a
        // deliverability row (notifiable_id is NOT NULL) and reading ->id on them
        // raises "Undefined property", which HandleExceptions promotes to a thrown
        // ErrorException and aborts the send.
        if (! $notifiable instanceof Model) {
            return;
        }

        // Comprehensive school_id detection
        $schoolId = $notifiable->school_id ?? null;

        if (!$schoolId && method_exists($notifiable, 'school')) {
            $schoolId = $notifiable->school->id ?? null;
        }

        // Fallback for User models (Parents/Staff)
        if (!$schoolId && $notifiable instanceof \App\Models\User) {
            // Check if it's a student's user account
            if ($notifiable->student) {
                $schoolId = $notifiable->student->school_id;
            } elseif ($notifiable->staff) {
                $schoolId = $notifiable->staff->school_id;
            }
        }

        if (!$schoolId) {
            // Platform-level users (superadmin) legitimately have no school —
            // their notifications aren't part of any school's communication log.
            // Don't warn for that normal case; it floods the log on every
            // superadmin notification.
            if (!($notifiable instanceof \App\Models\User && $notifiable->user_type === 'superadmin')) {
                Log::warning("Communication Log: Skipped 'Sent' entry. No school_id found for " . get_class($notifiable) . " ID: " . $notifiable->getKey());
            }
            return;
        }

        try {
            // Get the email directly from the notifiable. 
            // We avoid calling routeNotificationForMail() here because it would re-trigger 
            // the isDeliverable() logic and cause duplicate "SKIPPED" logs.
            $email = $notifiable->email ?? null;

            // For Students, try specific fields if 'email' is empty
            if (!$email && $notifiable instanceof \App\Models\Student) {
                $email = $notifiable->student_email ?? $notifiable->guardian_email ?? $notifiable->parent_email;
            }

            // Fallback to email property
            if (!$email && isset($notifiable->email)) {
                $email = $notifiable->email;
            }

            // If still no email, use a placeholder or ID
            if (!$email) {
                $email = "ID: " . $notifiable->getKey();
            }

            $channelName = class_basename($event->channel);
            $friendlyChannel = match (strtolower($channelName)) {
                'mail', 'mailchannel' => 'Mail',
                'smschannel', 'sms' => 'SMS',
                'whatsappchannel', 'whatsapp' => 'WhatsApp',
                default => $channelName
            };

            $subject = null;
            $messageContent = null;
            $notificationClass = get_class($event->notification);

            // Attempt to extract message content
            try {
                if ($friendlyChannel === 'Mail' && method_exists($event->notification, 'toMail')) {
                    $mailMessage = $event->notification->toMail($notifiable);
                    if ($mailMessage instanceof \Illuminate\Notifications\Messages\MailMessage) {
                        $subject = $mailMessage->subject;
                        // To get plain text content, rendering might require a view.
                        // We will just capture the intro and outro lines as a fallback text.
                        $lines = array_merge($mailMessage->introLines, [$mailMessage->actionText], $mailMessage->outroLines);
                        $messageContent = implode("\n", array_filter($lines));
                    }
                } elseif ($friendlyChannel === 'SMS' && method_exists($event->notification, 'toSms')) {
                    $smsData = $event->notification->toSms($notifiable);
                    if (is_array($smsData) && isset($smsData['message'])) {
                        $messageContent = $smsData['message'];
                    } elseif (is_string($smsData)) {
                        $messageContent = $smsData;
                    }
                } elseif ($friendlyChannel === 'WhatsApp' && method_exists($event->notification, 'toWhatsApp')) {
                    $waData = $event->notification->toWhatsApp($notifiable);
                    if (is_array($waData) && isset($waData['message'])) {
                        $messageContent = $waData['message'];
                    } elseif (is_string($waData)) {
                        $messageContent = $waData;
                    }
                }
            } catch (\Exception $e) {
                // Ignore rendering errors for logs
            }

            NotificationDeliverabilityLog::create([
                'school_id' => $schoolId,
                'notifiable_type' => get_class($notifiable),
                'notifiable_id' => $notifiable->getKey(),
                'recipient_email' => $email,
                'channel' => strtolower($friendlyChannel),
                'subject' => $subject,
                'message_content' => $messageContent,
                'status' => 'sent',
                'reason' => 'Sent via ' . $friendlyChannel,
                'notification_class' => $notificationClass,
            ]);
        } catch (\Exception $e) {
            Log::error("CRITICAL: Failed to log notification delivery: " . $e->getMessage() . " for school: " . $schoolId);
        }
    }
}

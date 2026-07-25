<?php

namespace App\Channels;

use Illuminate\Notifications\Notification;
use Twilio\Rest\Client;

class TwilioSmsChannel
{
    /**
     * Send the given notification.
     *
     * @param  mixed  $notifiable The user model
     * @param  \Illuminate\Notifications\Notification  $notification The notification class
     * @return void
     */
    public function send($notifiable, Notification $notification)
    {
        // Call a new method on our notification class to get the SMS content
        $message = $notification->toTwilio($notifiable);

        // If the message is empty, don't send anything
        if (empty($message)) {
            return;
        }
        
        // Get the recipient's phone number from the user model
        $to = $notifiable->routeNotificationFor('twilio');
        
        // If the user doesn't have a phone number, skip
        if (!$to) {
            return;
        }

        // Get Twilio credentials from the .env file
        $sid = config('services.twilio.sid');
        $token = config('services.twilio.token');
        $from = config('services.twilio.from');
        
        // If credentials are not set, skip
        if (!$sid || !$token || !$from) {
            \Log::error('Twilio credentials are not set.');
            return;
        }

        try {
            $client = new Client($sid, $token);

            $client->messages->create($to, [
                'from' => $from,
                'body' => $message
            ]);
        } catch (\Exception $e) {
            // Log any errors from Twilio
            \Log::error('Twilio SMS failed: ' . $e->getMessage());
        }
    }
}
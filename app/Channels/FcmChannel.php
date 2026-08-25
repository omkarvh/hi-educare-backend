<?php

namespace App\Channels;

use App\Models\FcmDeviceToken;
use App\Services\FcmService;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class FcmChannel
{
    public function __construct(
        private readonly FcmService $fcmService
    ) {}

    /**
     * Send the given notification via FCM push.
     */
    public function send(object $notifiable, Notification $notification): void
    {
        if (!method_exists($notification, 'toFcm')) {
            return;
        }

        $data = $notification->toFcm($notifiable);
        $title = $data['title'] ?? '';
        $body = $data['body'] ?? '';
        $school = $data['school'] ?? null;
        $extraData = $data['data'] ?? [];
        $image = $data['image'] ?? null; // optional rich-media (birthday/festival card)

        // 1. Validate essential data
        if (!$title || !$body || !$school) {
            Log::warning('[FCM Channel] Missing title, body, or school. Skipping.');
            return;
        }

        // 2. Check platform-level FCM configuration
        if (!$this->fcmService->isConfigured()) {
            Log::info('[FCM Channel] Platform FCM not configured. Skipping.');
            return;
        }

        // 3. Check school-level FCM toggle
        if (!$school->fcm_enabled) {
            Log::info("[FCM Channel] FCM disabled for school {$school->id}. Skipping.");
            return;
        }

        // 4. Get active device tokens for this notifiable (User) in this school
        $tokens = FcmDeviceToken::forUser($notifiable->id, $school->id)
            ->active()
            ->pluck('token')
            ->toArray();

        // CHECK FOR TEST OVERRIDE
        if (isset($notifiable->test_fcm_token_override) && !empty($notifiable->test_fcm_token_override)) {
            $tokens[] = $notifiable->test_fcm_token_override;
        }

        if (empty($tokens)) {
            Log::info("[FCM Channel] No active tokens for user {$notifiable->id} in school {$school->id}.");
            return;
        }

        // 5. Send via FcmService
        Log::info("[FCM Channel] Sending to " . count($tokens) . " device(s) for user {$notifiable->id}");
        $this->fcmService->sendToTokens($tokens, $title, $body, $extraData, $image);
    }
}

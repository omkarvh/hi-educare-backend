<?php

namespace App\Services;

use App\Models\FcmDeviceToken;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmService
{
    private const TOKEN_CACHE_KEY = 'fcm_oauth2_access_token';
    private const TOKEN_TTL_SECONDS = 3300; // 55 minutes (token valid for 60)
    private const FCM_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    /**
     * Check if FCM is configured at the platform level.
     */
    public function isConfigured(): bool
    {
        return Cache::remember('fcm_platform_configured', 300, function (): bool {
            $enabled = Setting::where('key', 'fcm_platform_enabled')->value('value');
            if ($enabled !== '1') {
                return false;
            }

            $serverConfig = Setting::where('key', 'fcm_server_config')->value('value');
            return !empty($serverConfig);
        });
    }

    /**
     * Get the Firebase project ID from the stored service account config.
     */
    public function getProjectId(): ?string
    {
        $config = $this->getServerConfig();
        return $config['project_id'] ?? null;
    }

    /**
     * Send push notification to all active device tokens for a user in a school.
     */
    public function sendToUser(User $user, int $schoolId, string $title, string $body, array $data = []): void
    {
        $tokens = FcmDeviceToken::forUser($user->id, $schoolId)
            ->active()
            ->pluck('token')
            ->toArray();

        if (empty($tokens)) {
            Log::info("[FCM] No active tokens for user {$user->id} in school {$schoolId}");
            return;
        }

        $this->sendToTokens($tokens, $title, $body, $data);
    }

    /**
     * Send push notification to specific device tokens.
     */
    public function sendToTokens(array $tokens, string $title, string $body, array $data = []): void
    {
        if (!$this->isConfigured()) {
            Log::info('[FCM] Platform FCM not configured. Skipping.');
            return;
        }

        $projectId = $this->getProjectId();
        if (!$projectId) {
            Log::error('[FCM] No project_id in service account config.');
            return;
        }

        $accessToken = $this->getAccessToken();
        if (!$accessToken) {
            Log::error('[FCM] Failed to obtain OAuth2 access token.');
            return;
        }

        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        // Ensure all data values are strings (FCM requirement)
        $stringData = [];
        foreach ($data as $k => $v) {
            $stringData[(string) $k] = (string) $v;
        }

        foreach ($tokens as $token) {
            try {
                $payload = [
                    'message' => [
                        'token' => $token,
                        'notification' => [
                            'title' => $title,
                            'body'  => $body,
                        ],
                        'android' => [
                            'priority' => 'high',
                            'notification' => [
                                'channel_id' => 'school_erp_notifications',
                                'sound'      => 'default',
                            ],
                        ],
                    ],
                ];

                if (!empty($stringData)) {
                    $payload['message']['data'] = $stringData;
                }

                $response = Http::withToken($accessToken)
                    ->timeout(10)
                    ->post($url, $payload);

                if ($response->successful()) {
                    Log::info("[FCM] Sent to token: " . substr($token, 0, 20) . '...');
                    // Touch last_used_at
                    FcmDeviceToken::where('token', $token)->update(['last_used_at' => now()]);
                } else {
                    $errorBody = $response->json();
                    $errorCode = $errorBody['error']['details'][0]['errorCode'] ?? ($errorBody['error']['status'] ?? 'UNKNOWN');

                    // Handle invalid/expired tokens
                    if (in_array($errorCode, ['UNREGISTERED', 'INVALID_ARGUMENT', 'NOT_FOUND'])) {
                        Log::warning("[FCM] Token invalidated ({$errorCode}), deactivating: " . substr($token, 0, 20) . '...');
                        FcmDeviceToken::where('token', $token)->update(['is_active' => false]);
                    } else {
                        Log::error("[FCM] Send failed ({$errorCode}): " . $response->body());
                    }
                }
            } catch (\Exception $e) {
                Log::error("[FCM] Exception sending to token: " . $e->getMessage());
            }
        }
    }

    /**
     * Get the OAuth2 access token, cached for ~55 minutes.
     */
    private function getAccessToken(): ?string
    {
        return Cache::remember(self::TOKEN_CACHE_KEY, self::TOKEN_TTL_SECONDS, function (): ?string {
            $config = $this->getServerConfig();
            if (!$config) {
                return null;
            }

            $privateKey = $config['private_key'] ?? null;
            $clientEmail = $config['client_email'] ?? null;
            $tokenUri = $config['token_uri'] ?? 'https://oauth2.googleapis.com/token';

            if (!$privateKey || !$clientEmail) {
                Log::error('[FCM] Service account missing private_key or client_email.');
                return null;
            }

            try {
                // Build JWT header
                $header = $this->base64urlEncode(json_encode([
                    'alg' => 'RS256',
                    'typ' => 'JWT',
                ]));

                // Build JWT claim set
                $now = time();
                $claims = $this->base64urlEncode(json_encode([
                    'iss'   => $clientEmail,
                    'scope' => self::FCM_SCOPE,
                    'aud'   => $tokenUri,
                    'iat'   => $now,
                    'exp'   => $now + 3600,
                ]));

                // Sign with RSA SHA-256
                $signatureInput = "{$header}.{$claims}";
                $signature = '';
                $key = openssl_pkey_get_private($privateKey);
                if (!$key) {
                    Log::error('[FCM] Failed to parse private key from service account.');
                    return null;
                }
                openssl_sign($signatureInput, $signature, $key, OPENSSL_ALGO_SHA256);
                $jwt = "{$signatureInput}." . $this->base64urlEncode($signature);

                // Exchange JWT for access token
                $response = Http::asForm()->post($tokenUri, [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion'  => $jwt,
                ]);

                if ($response->successful()) {
                    return $response->json('access_token');
                }

                Log::error('[FCM] Token exchange failed: ' . $response->body());
                return null;
            } catch (\Exception $e) {
                Log::error('[FCM] JWT generation failed: ' . $e->getMessage());
                return null;
            }
        });
    }

    /**
     * Get the parsed service account config from platform settings.
     *
     * @return array<string, mixed>|null
     */
    private function getServerConfig(): ?array
    {
        $raw = Setting::where('key', 'fcm_server_config')->value('value');
        if (empty($raw)) {
            return null;
        }

        $config = json_decode($raw, true);
        return is_array($config) ? $config : null;
    }

    /**
     * Base64url encode (RFC 4648 §5).
     */
    private function base64urlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}

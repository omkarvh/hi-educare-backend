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
     * Apps that ship as their OWN package and therefore need their own App ID.
     *
     * The parent app is the base config, not an overlay — everything here
     * layers on top of it. Adding an app means adding it to this list, a
     * `fcm_app_config_{key}` settings row and a field group in the superadmin
     * Push tab; nothing else in the send path changes, because all these
     * packages live in one Firebase project and share the service account.
     */
    public const OVERLAY_APPS = ['staff', 'driver'];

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
     * Which client-config flavour a signing-in user should receive.
     *
     * The parent app hard-rejects staff logins and vice versa, so user_type
     * maps 1:1 onto the app being used: parent/student → parent app, anything
     * else → staff app.
     */
    public static function appForUser(User $user): string
    {
        return in_array($user->user_type, ['parent', 'student'], true) ? 'parent' : 'staff';
    }

    /**
     * Resolve the Firebase CLIENT app config to hand a device at login.
     *
     * Layering (later wins, blank keys inherit):
     *   1. platform-global config (`fcm_app_config`) — the parent app's
     *      App ID / API Key registered in the shared Firebase project;
     *   2. for a non-parent app, the platform overrides for that app
     *      (`fcm_app_config_staff`, `fcm_app_config_driver`) — that package's
     *      own App ID;
     *   3. the school's white-label overrides (Tier B, own package name);
     *   4. for a non-parent app, the school's own overrides for that package
     *      (`app_config['staff']`, `app_config['driver']`) — a school shipping
     *      its own apps ships several packages, so it registers several App IDs.
     *
     * White-label / Tier B: a school shipping its own app package name has its
     * own App ID + API Key (registered in the shared Firebase project). Any key
     * the school leaves blank inherits from the platform-global config, so a
     * school typically only fills `appId` + `apiKey` and the shared
     * projectId / messagingSenderId / storageBucket flow through unchanged.
     *
     * Returns null only when nothing at all is configured.
     *
     * @return array<string, mixed>|null
     */
    public function appConfigFor(?\App\Models\School $school, string $app = 'parent'): ?array
    {
        $isOverlayApp = in_array($app, self::OVERLAY_APPS, true);
        $global = $this->getGlobalAppConfig();

        if ($isOverlayApp) {
            $overrides = $this->getAppOverrides($app);
            if (!empty($overrides)) {
                $global = array_merge($global ?? [], $overrides);
            }
        }

        $schoolConfig = null;
        if ($school) {
            // Avoid an extra query if the relation is already loaded.
            $fcmConfig = $school->relationLoaded('fcmConfig')
                ? $school->getRelation('fcmConfig')
                : $school->fcmConfig()->first();

            if ($fcmConfig && $fcmConfig->is_active) {
                $stored = (array) ($fcmConfig->app_config ?? []);

                // Every nested per-app block is an overlay, never a config key.
                // They are ALL stripped regardless of which app is asking, so a
                // driver's App ID can never leak into the parent app's config.
                $overlays = [];
                foreach (self::OVERLAY_APPS as $key) {
                    $overlays[$key] = array_filter(
                        (array) ($stored[$key] ?? []),
                        fn ($v) => $v !== null && $v !== ''
                    );
                    unset($stored[$key]);
                }

                $schoolConfig = array_filter(
                    $stored,
                    fn ($v) => $v !== null && $v !== ''
                );

                if ($isOverlayApp && !empty($overlays[$app])) {
                    $schoolConfig = array_merge($schoolConfig, $overlays[$app]);
                }
            }
        }

        if (empty($schoolConfig)) {
            return $global ?: null;
        }

        // School values win; blank keys fall back to the global config.
        $merged = array_merge($global ?? [], $schoolConfig);
        return $merged ?: null;
    }

    /**
     * The platform-global client app config (settings key `fcm_app_config`).
     *
     * @return array<string, mixed>|null
     */
    private function getGlobalAppConfig(): ?array
    {
        $raw = Setting::where('key', 'fcm_app_config')->value('value');
        if (empty($raw)) {
            return null;
        }

        $config = json_decode($raw, true);
        return is_array($config) ? $config : null;
    }

    /**
     * Per-app client-config overrides (settings key `fcm_app_config_{$app}`).
     *
     * Typically only `appId` (+ `apiKey`); blank keys inherit from the global
     * config. Empty array = nothing configured → that app falls back entirely
     * to the parent-app config, which is the behaviour every install had before
     * its overlay existed.
     *
     * @return array<string, mixed>
     */
    private function getAppOverrides(string $app): array
    {
        $raw = Setting::where('key', "fcm_app_config_{$app}")->value('value');
        if (empty($raw)) {
            return [];
        }

        $config = json_decode($raw, true);
        if (!is_array($config)) {
            return [];
        }

        return array_filter($config, fn ($v) => $v !== null && $v !== '');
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
    public function sendToTokens(array $tokens, string $title, string $body, array $data = [], ?string $image = null): void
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

                // Optional rich-media image (e.g. a birthday/festival card). FCM
                // v1 renders notification.image on both the top-level and Android
                // blocks; older callers pass null and are unaffected.
                if ($image) {
                    $payload['message']['notification']['image'] = $image;
                    $payload['message']['android']['notification']['image'] = $image;
                }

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

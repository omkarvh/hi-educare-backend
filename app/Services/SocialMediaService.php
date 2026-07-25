<?php

namespace App\Services;

use App\Models\School;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SocialMediaService — Facebook & Instagram Graph API integration.
 *
 * Handles OAuth flow (login URL → callback → token exchange),
 * posting to Facebook Pages and Instagram Business accounts,
 * and automatic token refresh before expiry.
 *
 * Follows the TelegramService pattern: never throws, returns bool/array.
 */
class SocialMediaService
{
    private const TIMEOUT_SECONDS = 15;
    private const RETRY_TIMES = 2;
    private const RETRY_SLEEP_MS = 500;

    // =========================================================================
    // OAuth Flow
    // =========================================================================

    /**
     * Build the Meta OAuth URL that redirects the school admin to Facebook login.
     *
     * @param School $school The school initiating the connection
     * @return string The full OAuth URL to redirect the user to
     */
    public function getLoginUrl(School $school): string
    {
        $appId = config('services.meta.app_id');
        $graphVersion = config('services.meta.graph_version', 'v21.0');
        $permissions = implode(',', config('services.meta.permissions', []));

        // State = school_id:hmac — prevents CSRF and identifies the school on callback
        $state = $school->id . ':' . hash_hmac('sha256', (string) $school->id, config('app.key'));

        $callbackUrl = route('social-media.callback');

        return "https://www.facebook.com/{$graphVersion}/dialog/oauth?" . http_build_query([
            'client_id'     => $appId,
            'redirect_uri'  => $callbackUrl,
            'state'         => $state,
            'scope'         => $permissions,
            'response_type' => 'code',
        ]);
    }

    /**
     * Handle the OAuth callback: exchange code for token, fetch pages + IG accounts.
     *
     * @param string $code Authorization code from Meta
     * @param string $state The state parameter (school_id:hmac)
     * @return array{success: bool, school_id: int|null, error: string|null}
     */
    public function handleCallback(string $code, string $state): array
    {
        // Validate state
        $parts = explode(':', $state, 2);
        if (count($parts) !== 2) {
            return ['success' => false, 'school_id' => null, 'error' => 'Invalid state parameter.'];
        }

        [$schoolId, $hmac] = $parts;
        $expectedHmac = hash_hmac('sha256', $schoolId, config('app.key'));

        if (!hash_equals($expectedHmac, $hmac)) {
            return ['success' => false, 'school_id' => null, 'error' => 'State HMAC mismatch — possible CSRF.'];
        }

        $school = School::withoutGlobalScopes()->find((int) $schoolId);
        if (!$school) {
            return ['success' => false, 'school_id' => (int) $schoolId, 'error' => 'School not found.'];
        }

        $graphVersion = config('services.meta.graph_version', 'v21.0');
        $appId = config('services.meta.app_id');
        $appSecret = config('services.meta.app_secret');
        $callbackUrl = route('social-media.callback');

        // Step 1: Exchange code → short-lived token
        try {
            $tokenResponse = Http::timeout(self::TIMEOUT_SECONDS)
                ->get("https://graph.facebook.com/{$graphVersion}/oauth/access_token", [
                    'client_id'     => $appId,
                    'client_secret' => $appSecret,
                    'redirect_uri'  => $callbackUrl,
                    'code'          => $code,
                ]);

            if (!$tokenResponse->successful() || !$tokenResponse->json('access_token')) {
                Log::error('SocialMediaService: Token exchange failed.', ['response' => $tokenResponse->json()]);
                return ['success' => false, 'school_id' => $school->id, 'error' => 'Token exchange failed: ' . ($tokenResponse->json('error.message') ?? 'Unknown error')];
            }

            $shortToken = $tokenResponse->json('access_token');
        } catch (\Exception $e) {
            Log::error('SocialMediaService: Token exchange HTTP error.', ['error' => $e->getMessage()]);
            return ['success' => false, 'school_id' => $school->id, 'error' => 'Connection failed during token exchange.'];
        }

        // Step 2: Exchange short token → long-lived token (60 days)
        try {
            $longTokenResponse = Http::timeout(self::TIMEOUT_SECONDS)
                ->get("https://graph.facebook.com/{$graphVersion}/oauth/access_token", [
                    'grant_type'        => 'fb_exchange_token',
                    'client_id'         => $appId,
                    'client_secret'     => $appSecret,
                    'fb_exchange_token'  => $shortToken,
                ]);

            if (!$longTokenResponse->successful() || !$longTokenResponse->json('access_token')) {
                Log::error('SocialMediaService: Long-lived token exchange failed.', ['response' => $longTokenResponse->json()]);
                return ['success' => false, 'school_id' => $school->id, 'error' => 'Long-lived token exchange failed.'];
            }

            $longToken = $longTokenResponse->json('access_token');
            $expiresIn = $longTokenResponse->json('expires_in', 5184000); // default 60 days
        } catch (\Exception $e) {
            Log::error('SocialMediaService: Long-lived token HTTP error.', ['error' => $e->getMessage()]);
            return ['success' => false, 'school_id' => $school->id, 'error' => 'Connection failed during long-lived token exchange.'];
        }

        // Step 3: Fetch Facebook Pages
        try {
            $pagesResponse = Http::timeout(self::TIMEOUT_SECONDS)
                ->get("https://graph.facebook.com/{$graphVersion}/me/accounts", [
                    'access_token' => $longToken,
                    'fields'       => 'id,name,access_token,instagram_business_account{id,name,username}',
                ]);

            if (!$pagesResponse->successful()) {
                Log::error('SocialMediaService: Pages fetch failed.', ['response' => $pagesResponse->json()]);
                return ['success' => false, 'school_id' => $school->id, 'error' => 'Failed to fetch Facebook Pages.'];
            }

            $pages = $pagesResponse->json('data', []);

            if (empty($pages)) {
                return ['success' => false, 'school_id' => $school->id, 'error' => 'No Facebook Pages found for this account. You must manage at least one Page.'];
            }

            // Use the first page by default (admin can change later)
            $primaryPage = $pages[0];
            $igAccount = $primaryPage['instagram_business_account'] ?? null;

            $config = [
                'user_token'        => $longToken,
                'token_expires_at'  => now()->addSeconds($expiresIn)->toISOString(),
                'page_id'           => $primaryPage['id'],
                'page_name'         => $primaryPage['name'],
                'page_access_token' => $primaryPage['access_token'],
                'ig_user_id'        => $igAccount['id'] ?? null,
                'ig_username'       => $igAccount['username'] ?? null,
                'connected_at'      => now()->toISOString(),
                'all_pages'         => array_map(fn(array $p): array => [
                    'id'   => $p['id'],
                    'name' => $p['name'],
                    'ig'   => $p['instagram_business_account'] ?? null,
                ], $pages),
            ];

            $school->update(['social_media_config' => $config]);

            return ['success' => true, 'school_id' => $school->id, 'error' => null];
        } catch (\Exception $e) {
            Log::error('SocialMediaService: Pages fetch HTTP error.', ['error' => $e->getMessage()]);
            return ['success' => false, 'school_id' => $school->id, 'error' => 'Connection failed while fetching pages.'];
        }
    }

    // =========================================================================
    // Posting
    // =========================================================================

    /**
     * Post to Facebook Page feed.
     *
     * @param School $school The school whose page to post to
     * @param string $message The text content of the post
     * @param string|null $imageUrl Publicly accessible URL for image posts
     * @return bool True on success
     */
    public function postToFacebook(School $school, string $message, ?string $imageUrl = null): bool
    {
        $config = $school->social_media_config;
        if (!$config || empty($config['page_id']) || empty($config['page_access_token'])) {
            Log::warning('SocialMediaService: Cannot post to Facebook — not connected.', ['school_id' => $school->id]);
            return false;
        }

        $this->refreshTokenIfNeeded($school);

        // Re-read config after potential refresh
        $config = $school->fresh()->social_media_config;
        $graphVersion = config('services.meta.graph_version', 'v21.0');
        $pageId = $config['page_id'];
        $pageToken = $config['page_access_token'];

        try {
            if ($imageUrl) {
                // Photo post
                $response = Http::timeout(self::TIMEOUT_SECONDS)
                    ->retry(self::RETRY_TIMES, self::RETRY_SLEEP_MS)
                    ->post("https://graph.facebook.com/{$graphVersion}/{$pageId}/photos", [
                        'url'          => $imageUrl,
                        'caption'      => $message,
                        'access_token' => $pageToken,
                    ]);
            } else {
                // Text/link post
                $response = Http::timeout(self::TIMEOUT_SECONDS)
                    ->retry(self::RETRY_TIMES, self::RETRY_SLEEP_MS)
                    ->post("https://graph.facebook.com/{$graphVersion}/{$pageId}/feed", [
                        'message'      => $message,
                        'access_token' => $pageToken,
                    ]);
            }

            if ($response->successful() && $response->json('id')) {
                Log::info('SocialMediaService: Facebook post published.', ['school_id' => $school->id, 'post_id' => $response->json('id')]);
                return true;
            }

            Log::error('SocialMediaService: Facebook post failed.', [
                'school_id' => $school->id,
                'status'    => $response->status(),
                'response'  => $response->json(),
            ]);
            return false;
        } catch (\Exception $e) {
            Log::error('SocialMediaService: Facebook post HTTP error.', [
                'school_id' => $school->id,
                'error'     => $e->getMessage(),
            ]);
            return false;
        }
    }

    /**
     * Post to Instagram Business account (requires a publicly accessible image URL).
     *
     * Two-step process:
     * 1. Create a media container
     * 2. Publish the container
     *
     * @param School $school The school whose IG account to post to
     * @param string $caption The caption text
     * @param string $imageUrl Publicly accessible URL for the image (REQUIRED for IG)
     * @return bool True on success
     */
    public function postToInstagram(School $school, string $caption, string $imageUrl): bool
    {
        $config = $school->social_media_config;
        if (!$config || empty($config['ig_user_id']) || empty($config['page_access_token'])) {
            Log::info('SocialMediaService: Instagram not configured, skipping.', ['school_id' => $school->id]);
            return false;
        }

        $this->refreshTokenIfNeeded($school);

        $config = $school->fresh()->social_media_config;
        $graphVersion = config('services.meta.graph_version', 'v21.0');
        $igUserId = $config['ig_user_id'];
        $accessToken = $config['page_access_token'];

        try {
            // Step 1: Create media container
            $containerResponse = Http::timeout(30)
                ->post("https://graph.facebook.com/{$graphVersion}/{$igUserId}/media", [
                    'image_url'    => $imageUrl,
                    'caption'      => $caption,
                    'access_token' => $accessToken,
                ]);

            if (!$containerResponse->successful() || !$containerResponse->json('id')) {
                Log::error('SocialMediaService: Instagram container creation failed.', [
                    'school_id' => $school->id,
                    'response'  => $containerResponse->json(),
                ]);
                return false;
            }

            $containerId = $containerResponse->json('id');

            // Wait briefly for container processing (IG recommendation)
            sleep(3);

            // Step 2: Publish the container
            $publishResponse = Http::timeout(self::TIMEOUT_SECONDS)
                ->retry(self::RETRY_TIMES, self::RETRY_SLEEP_MS)
                ->post("https://graph.facebook.com/{$graphVersion}/{$igUserId}/media_publish", [
                    'creation_id'  => $containerId,
                    'access_token' => $accessToken,
                ]);

            if ($publishResponse->successful() && $publishResponse->json('id')) {
                Log::info('SocialMediaService: Instagram post published.', ['school_id' => $school->id, 'media_id' => $publishResponse->json('id')]);
                return true;
            }

            Log::error('SocialMediaService: Instagram publish failed.', [
                'school_id' => $school->id,
                'response'  => $publishResponse->json(),
            ]);
            return false;
        } catch (\Exception $e) {
            Log::error('SocialMediaService: Instagram post HTTP error.', [
                'school_id' => $school->id,
                'error'     => $e->getMessage(),
            ]);
            return false;
        }
    }

    // =========================================================================
    // Connection Management
    // =========================================================================

    /**
     * Check if the school has active social media credentials.
     */
    public function isConnected(School $school): bool
    {
        $config = $school->social_media_config;
        return !empty($config) && !empty($config['page_id']) && !empty($config['page_access_token']);
    }

    /**
     * Clear stored social media config (disconnect).
     */
    public function disconnect(School $school): void
    {
        $school->update(['social_media_config' => null]);
        Log::info('SocialMediaService: School disconnected from social media.', ['school_id' => $school->id]);
    }

    /**
     * Auto-refresh the long-lived user token if within 7 days of expiry.
     * Page tokens derived from long-lived user tokens are perpetual,
     * but the user token itself needs periodic refresh.
     */
    public function refreshTokenIfNeeded(School $school): void
    {
        $config = $school->social_media_config;
        if (!$config || empty($config['token_expires_at'])) {
            return;
        }

        $expiresAt = \Carbon\Carbon::parse($config['token_expires_at']);

        // Only refresh if within 7 days of expiry
        if ($expiresAt->diffInDays(now()) > 7) {
            return;
        }

        $graphVersion = config('services.meta.graph_version', 'v21.0');
        $appId = config('services.meta.app_id');
        $appSecret = config('services.meta.app_secret');

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->get("https://graph.facebook.com/{$graphVersion}/oauth/access_token", [
                    'grant_type'        => 'fb_exchange_token',
                    'client_id'         => $appId,
                    'client_secret'     => $appSecret,
                    'fb_exchange_token'  => $config['user_token'],
                ]);

            if ($response->successful() && $response->json('access_token')) {
                $newToken = $response->json('access_token');
                $expiresIn = $response->json('expires_in', 5184000);

                // Now re-fetch pages with new token to get updated page tokens
                $pagesResponse = Http::timeout(self::TIMEOUT_SECONDS)
                    ->get("https://graph.facebook.com/{$graphVersion}/me/accounts", [
                        'access_token' => $newToken,
                        'fields'       => 'id,name,access_token,instagram_business_account{id,name,username}',
                    ]);

                if ($pagesResponse->successful()) {
                    $pages = $pagesResponse->json('data', []);
                    $matchedPage = collect($pages)->firstWhere('id', $config['page_id']);

                    if ($matchedPage) {
                        $config['user_token'] = $newToken;
                        $config['token_expires_at'] = now()->addSeconds($expiresIn)->toISOString();
                        $config['page_access_token'] = $matchedPage['access_token'];

                        $igAccount = $matchedPage['instagram_business_account'] ?? null;
                        if ($igAccount) {
                            $config['ig_user_id'] = $igAccount['id'];
                            $config['ig_username'] = $igAccount['username'] ?? $config['ig_username'];
                        }

                        $school->update(['social_media_config' => $config]);
                        Log::info('SocialMediaService: Token refreshed successfully.', ['school_id' => $school->id]);
                    }
                }
            } else {
                Log::warning('SocialMediaService: Token refresh failed.', [
                    'school_id' => $school->id,
                    'response'  => $response->json(),
                ]);
            }
        } catch (\Exception $e) {
            Log::error('SocialMediaService: Token refresh HTTP error.', [
                'school_id' => $school->id,
                'error'     => $e->getMessage(),
            ]);
        }
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    /**
     * Dispatch social media posts for a piece of school content.
     * Called from controllers after creating notices, events, or gallery albums.
     *
     * This runs after the HTTP response is sent (non-blocking).
     *
     * @param School $school The school that owns the content
     * @param string $message Text content to post
     * @param string|null $imageUrl Optional public image URL
     * @param bool $postToFb Whether to post to Facebook
     * @param bool $postToIg Whether to post to Instagram
     */
    public function dispatchPosts(
        School $school,
        string $message,
        ?string $imageUrl = null,
        bool $postToFb = true,
        bool $postToIg = true
    ): void {
        if (!$this->isConnected($school)) {
            return;
        }

        if ($postToFb) {
            $this->postToFacebook($school, $message, $imageUrl);
        }

        if ($postToIg && $imageUrl) {
            $this->postToInstagram($school, $message, $imageUrl);
        }
    }

    /**
     * Switch the active page for a connected school (when multiple pages exist).
     *
     * @param School $school The school
     * @param string $pageId The page ID to switch to
     * @return bool True on success
     */
    public function switchActivePage(School $school, string $pageId): bool
    {
        $config = $school->social_media_config;
        if (!$config || empty($config['all_pages'])) {
            return false;
        }

        $matchedPage = collect($config['all_pages'])->firstWhere('id', $pageId);
        if (!$matchedPage) {
            return false;
        }

        // Re-fetch the page token with the user token
        $graphVersion = config('services.meta.graph_version', 'v21.0');

        try {
            $pagesResponse = Http::timeout(self::TIMEOUT_SECONDS)
                ->get("https://graph.facebook.com/{$graphVersion}/me/accounts", [
                    'access_token' => $config['user_token'],
                    'fields'       => 'id,name,access_token,instagram_business_account{id,name,username}',
                ]);

            if ($pagesResponse->successful()) {
                $freshPage = collect($pagesResponse->json('data', []))->firstWhere('id', $pageId);
                if ($freshPage) {
                    $igAccount = $freshPage['instagram_business_account'] ?? null;
                    $config['page_id'] = $freshPage['id'];
                    $config['page_name'] = $freshPage['name'];
                    $config['page_access_token'] = $freshPage['access_token'];
                    $config['ig_user_id'] = $igAccount['id'] ?? null;
                    $config['ig_username'] = $igAccount['username'] ?? null;

                    $school->update(['social_media_config' => $config]);
                    return true;
                }
            }
        } catch (\Exception $e) {
            Log::error('SocialMediaService: Page switch failed.', ['error' => $e->getMessage()]);
        }

        return false;
    }
}

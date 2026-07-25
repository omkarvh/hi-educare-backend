<?php

declare(strict_types=1);

namespace App\Services\Meeting\Providers;

use App\Models\LiveClass;
use App\Models\User;
use App\Services\Meeting\AbstractMeetingProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Zoom — meetings created via the Zoom REST API using Server-to-Server OAuth.
 *
 * The school provides an Account ID + Client ID + Client Secret (from a
 * Server-to-Server OAuth app in the Zoom Marketplace). We create the meeting on
 * schedule and hand back the attendee join_url and the host start_url.
 * Attendance is captured via Zoom webhooks (participant joined/left) — see the
 * webhook controller (P3b), not this class.
 */
class ZoomProvider extends AbstractMeetingProvider
{
    private const OAUTH_URL = 'https://zoom.us/oauth/token';
    private const API_BASE  = 'https://api.zoom.us/v2';

    public function key(): string
    {
        return 'zoom';
    }

    public static function schema(): array
    {
        return static::mergeSchema([
            'display_name' => 'Zoom',
            'flow'         => 'redirect',
            'needs_credentials' => true,
            'capabilities' => [
                'api_create_meeting' => true,
                'auto_attendance'    => 'webhook',
                'recordings'         => 'api',
                'host_key_separate'  => true,
            ],
            'fields' => [
                ['key' => 'account_id',    'label' => 'Account ID',    'help' => 'Server-to-Server OAuth app → App Credentials.', 'type' => 'text',     'required' => true],
                ['key' => 'client_id',     'label' => 'Client ID',     'help' => 'Server-to-Server OAuth app → App Credentials.', 'type' => 'text',     'required' => true],
                ['key' => 'client_secret', 'label' => 'Client Secret', 'help' => 'Server-to-Server OAuth app → App Credentials.', 'type' => 'password', 'required' => true],
            ],
            'setup_steps' => [
                'In the Zoom Marketplace, create a Server-to-Server OAuth app.',
                'Grant the meeting:write and meeting:read scopes, then activate the app.',
                'Copy the Account ID, Client ID and Client Secret into the fields below.',
            ],
            'docs_url' => 'https://developers.zoom.us/docs/internal-apps/s2s-oauth/',
        ]);
    }

    public function provision(LiveClass $liveClass): void
    {
        $payload = [
            'topic'      => $liveClass->title,
            'type'       => 2, // scheduled meeting
            'start_time' => $liveClass->start_time->toIso8601String(),
            'duration'   => (int) $liveClass->duration_minutes,
            'timezone'   => $liveClass->timezone ?: config('app.timezone', 'UTC'),
            'agenda'     => (string) ($liveClass->description ?? ''),
            'settings'   => [
                'join_before_host' => true,
                'waiting_room'     => false,
                'approval_type'    => 2, // no registration required
                'meeting_authentication' => false,
            ],
        ];

        // Idempotent: update the existing meeting instead of creating a duplicate.
        if (! empty($liveClass->provider_meeting_id)) {
            $this->request('patch', '/meetings/' . $liveClass->provider_meeting_id, $payload);
            $meeting = $this->request('get', '/meetings/' . $liveClass->provider_meeting_id);
        } else {
            $meeting = $this->request('post', '/users/me/meetings', $payload);
        }

        $liveClass->provider_meeting_id = (string) ($meeting['id'] ?? $liveClass->provider_meeting_id);
        $liveClass->join_url = $meeting['join_url'] ?? $liveClass->join_url;
        $liveClass->host_url = $meeting['start_url'] ?? $liveClass->host_url;
        $liveClass->meeting_link = $liveClass->join_url; // attendee-facing link
        $liveClass->provider_meta = [
            'password' => $meeting['password'] ?? ($meeting['encrypted_password'] ?? null),
            'host_id'  => $meeting['host_id'] ?? null,
        ];
        $liveClass->save();
    }

    public function cancelMeeting(LiveClass $liveClass): void
    {
        if (empty($liveClass->provider_meeting_id)) {
            return;
        }
        try {
            $this->request('delete', '/meetings/' . $liveClass->provider_meeting_id);
        } catch (\Throwable $e) {
            // A class can still be removed locally even if the remote delete fails.
            Log::warning('Zoom meeting delete failed: ' . $e->getMessage());
        }
    }

    public function hostJoinContext(LiveClass $liveClass, User $user): array
    {
        return ['mode' => 'redirect', 'url' => (string) ($liveClass->host_url ?: $liveClass->meeting_link ?: '')];
    }

    public function attendeeJoinContext(LiveClass $liveClass, User $user): array
    {
        return ['mode' => 'redirect', 'url' => (string) ($liveClass->join_url ?: $liveClass->meeting_link ?: '')];
    }

    /**
     * Fetch (and cache) a Server-to-Server OAuth access token.
     */
    private function accessToken(): string
    {
        $accountId = trim((string) ($this->credentials['account_id'] ?? ''));
        $clientId = trim((string) ($this->credentials['client_id'] ?? ''));
        $clientSecret = trim((string) ($this->credentials['client_secret'] ?? ''));

        if ($accountId === '' || $clientId === '' || $clientSecret === '') {
            throw new \RuntimeException('Zoom credentials are incomplete.');
        }

        $cacheKey = 'zoom_s2s_token_' . md5($accountId . $clientId);

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($accountId, $clientId, $clientSecret) {
            $response = Http::asForm()
                ->withBasicAuth($clientId, $clientSecret)
                ->post(self::OAUTH_URL, [
                    'grant_type' => 'account_credentials',
                    'account_id' => $accountId,
                ]);

            if (! $response->successful() || ! $response->json('access_token')) {
                throw new \RuntimeException('Zoom authentication failed: ' . $response->body());
            }

            return (string) $response->json('access_token');
        });
    }

    /**
     * Issue an authenticated Zoom API request.
     *
     * @param array<string,mixed> $body
     * @return array<string,mixed>
     */
    private function request(string $method, string $path, array $body = []): array
    {
        $http = Http::withToken($this->accessToken())->acceptJson();

        $response = match ($method) {
            'get'    => $http->get(self::API_BASE . $path),
            'post'   => $http->post(self::API_BASE . $path, $body),
            'patch'  => $http->patch(self::API_BASE . $path, $body),
            'delete' => $http->delete(self::API_BASE . $path),
            default  => throw new \InvalidArgumentException("Unsupported method {$method}"),
        };

        if (! $response->successful()) {
            throw new \RuntimeException('Zoom API error (' . $response->status() . '): ' . $response->body());
        }

        return is_array($response->json()) ? $response->json() : [];
    }
}

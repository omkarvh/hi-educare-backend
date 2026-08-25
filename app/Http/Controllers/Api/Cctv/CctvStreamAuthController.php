<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Cctv;

use App\Http\Controllers\Controller;
use App\Models\Cctv\CctvStreamToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * The media server's authorisation callback — the piece that makes a CCTV
 * stream URL genuinely unshareable.
 *
 * MediaMTX is configured with an external auth endpoint pointing here. Before
 * it serves a single HLS segment it POSTs the requested path and query string;
 * 200 means play, 401 means refuse. That moves the access decision off the
 * client and onto the server for EVERY request, not just the first — so a
 * parent who copies the manifest URL out of the app finds it dead within
 * minutes, and an admin who revokes a session kills it mid-playback.
 *
 * This endpoint is deliberately unauthenticated in the session sense: it is a
 * server-to-server call from the media host, which has no Laravel session. It is
 * protected instead by (a) a shared secret the media server sends, and (b) the
 * fact that the only thing it will ever say yes to is a live, unexpired,
 * path-pinned token. It never reveals whether a path exists.
 *
 * Setup lives in docs/cctv-module-plan.md — without that configuration this
 * endpoint is simply never called, and the module degrades to Slice 1's
 * guarantees (authorised issuance, no per-segment enforcement).
 */
class CctvStreamAuthController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        if (!$this->callerIsTrusted($request)) {
            // 401, not 403: to MediaMTX any non-2xx is a refusal, and we prefer
            // not to distinguish "bad secret" from "bad token" to a caller that
            // should never see either.
            return response()->json(['status' => 'denied'], 401);
        }

        // MediaMTX sends: action (read|publish), path, query, ip, protocol, …
        $action = (string) $request->input('action', 'read');
        $path = trim((string) $request->input('path'), '/');

        // Publishing is the camera pushing video IN. That is authenticated by
        // the camera's own credentials on the media server, not by a viewer
        // token, so this endpoint must never green-light it.
        if ($action !== 'read') {
            return response()->json(['status' => 'denied'], 401);
        }

        $plaintext = $this->extractToken($request);

        if ($plaintext === null || $path === '') {
            return response()->json(['status' => 'denied'], 401);
        }

        $token = CctvStreamToken::resolve($plaintext, $path);

        if (!$token) {
            return response()->json(['status' => 'denied'], 401);
        }

        $token->markUsed();

        return response()->json(['status' => 'ok']);
    }

    /**
     * The token can arrive either as MediaMTX's own `token` field or inside the
     * forwarded `query` string, depending on version and protocol. Accept both
     * rather than pin the module to one media-server release.
     */
    private function extractToken(Request $request): ?string
    {
        if ($direct = $request->input('token')) {
            return (string) $direct;
        }

        parse_str((string) $request->input('query'), $params);

        return isset($params['cctv_token']) ? (string) $params['cctv_token'] : null;
    }

    /**
     * A shared secret set on both sides (CCTV_STREAM_AUTH_SECRET).
     *
     * When it is unset the endpoint refuses everything instead of falling open —
     * an unconfigured deployment must not become an open validator that any
     * host on the internet can query for token liveness.
     */
    private function callerIsTrusted(Request $request): bool
    {
        $expected = (string) config('cctv.stream_auth_secret');

        if ($expected === '') {
            Log::warning('CCTV stream-auth called but CCTV_STREAM_AUTH_SECRET is not set; refusing.');
            return false;
        }

        $provided = (string) ($request->header('X-CCTV-Auth') ?: $request->input('auth_secret', ''));

        return $provided !== '' && hash_equals($expected, $provided);
    }
}

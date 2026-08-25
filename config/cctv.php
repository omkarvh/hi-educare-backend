<?php

declare(strict_types=1);

/**
 * CCTV / Live Surveillance module configuration.
 *
 * Only the deployment-specific bits live here. Access rules are code
 * (CctvAccessService) and per-school policy is data (schools.cctv_* columns and
 * the per-camera flags) — neither belongs in a config file a tenant cannot see
 * or change.
 */
return [

    /*
     |----------------------------------------------------------------------
     | Media-server auth secret
     |----------------------------------------------------------------------
     |
     | Shared with MediaMTX so its external-auth callback to
     | /api/cctv/stream-auth can be trusted. Leave unset and the callback
     | refuses every request — see CctvStreamAuthController for why it fails
     | closed rather than open.
     |
     */
    'stream_auth_secret' => env('CCTV_STREAM_AUTH_SECRET', ''),

    /*
     |----------------------------------------------------------------------
     | Stale-session grace
     |----------------------------------------------------------------------
     |
     | How long a view log may go without a client heartbeat before the reaper
     | closes it. Must comfortably exceed CctvStreamService::HEARTBEAT_SECONDS
     | or a viewer on a slow connection gets logged out of their own session.
     |
     */
    'stale_session_grace_seconds' => (int) env('CCTV_STALE_SESSION_GRACE', 180),

];

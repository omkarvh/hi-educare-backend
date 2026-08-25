<?php

namespace App\Http\Controllers\School\Cctv;

use App\Http\Controllers\Controller;
use App\Models\Cctv\CctvViewLog;
use App\Services\Cctv\CctvAccessService;
use App\Services\Cctv\CctvStreamService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * CCTV / Live Surveillance module — the staff-facing wall.
 *
 * Reuses the existing camera fleet — `biometric_devices` rows with
 * push_mode='camera' (RTSP → MediaMTX → HLS) — and exposes it as a first-class
 * surveillance surface rather than an attendance-device detail page.
 *
 * TENANT SAFETY: this controller never queries cameras itself. Every lookup goes
 * through CctvAccessService, which is school-scoped by construction. The legacy
 * biometric device controls have a documented cross-tenant IDOR (findOrFail with
 * no school scope); routing all access through one service is what keeps that
 * pattern from creeping back in. See docs/cctv-module-plan.md §4.
 *
 * Slice 2 changed two things here:
 *   - the wall is now class-scoped for teachers (cctv.view.own) as well as
 *     whole-school for admins (cctv.view);
 *   - `watch` opens a LOGGED session and returns a SHORT-LIVED tokenised URL
 *     instead of a permanent manifest link.
 */
class CctvController extends Controller
{
    public function __construct(
        private readonly CctvAccessService $access,
        private readonly CctvStreamService $streams,
    ) {
    }

    /**
     * Multi-camera live wall, scoped to what this viewer may see.
     */
    public function wall(): View
    {
        $cameras = $this->access->camerasFor(Auth::user());

        return view('school.cctv.wall', compact('cameras'));
    }

    /**
     * Authorised live-stream access for a single camera.
     *
     * THE SECURE SEAM: the wall never embeds a raw MediaMTX URL. It calls this,
     * which re-checks who the viewer is, opens an access-log row, and hands back
     * a URL carrying a token that dies in minutes. A 404 (rather than 403) for a
     * camera outside the viewer's scope is deliberate — a teacher has no
     * legitimate way to know which camera ids exist.
     */
    public function watch(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        $camera = $this->access->findCameraForStaff($user, $id);

        abort_if($camera === null, 404);

        if (!$camera->stream_key) {
            return response()->json([
                'message' => 'This camera has no live stream configured yet.',
            ], 422);
        }

        $viewerType = $user->can('cctv.view')
            ? CctvViewLog::VIEWER_ADMIN
            : CctvViewLog::VIEWER_STAFF;

        $session = $this->streams->openView($camera, $user, $viewerType, $request);

        return response()->json([
            'id'            => $camera->id,
            'name'          => $camera->cctv_label,
            'is_online'     => $camera->is_online,
            'faces_loaded'  => $camera->faces_loaded,
            'detection_fps' => $camera->detection_fps,
        ] + $session);
    }

    /**
     * Mint a fresh token for a session already in flight.
     *
     * Re-authorises from scratch rather than trusting the open session: a
     * teacher's assignment can change, a camera can be taken out of the module,
     * and a renew that skipped the check would outlive the permission that
     * granted it.
     */
    public function renew(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        $camera = $this->access->findCameraForStaff($user, $id);

        abort_if($camera === null, 404);

        $viewerType = $user->can('cctv.view')
            ? CctvViewLog::VIEWER_ADMIN
            : CctvViewLog::VIEWER_STAFF;

        return response()->json($this->streams->renew(
            $camera,
            $user,
            $viewerType,
            $request,
            $request->integer('view_log_id') ?: null
        ));
    }

    /** Client heartbeat — keeps the logged duration honest for abandoned tabs. */
    public function heartbeat(Request $request, int $viewLogId): JsonResponse
    {
        return response()->json([
            'ok' => $this->streams->heartbeat($viewLogId, Auth::user()),
        ]);
    }

    /** Stop watching: closes the log row and revokes the session's tokens. */
    public function close(Request $request, int $viewLogId): JsonResponse
    {
        return response()->json([
            'ok' => $this->streams->closeView($viewLogId, Auth::user()),
        ]);
    }

    /**
     * Live online/offline status for the viewer's cameras, polled by the wall so
     * the LIVE/OFFLINE dots stay current without a full reload. Kept
     * intentionally small — the per-camera manifest is fetched via `watch`.
     */
    public function status(): JsonResponse
    {
        $cameras = $this->access->camerasFor(Auth::user());

        return response()->json([
            'cameras' => $cameras->map(fn ($c) => [
                'id'        => $c->id,
                'is_online' => $c->is_online,
            ])->values(),
        ]);
    }
}

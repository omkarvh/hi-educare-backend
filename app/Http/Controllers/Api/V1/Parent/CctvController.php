<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\Cctv\CctvParentConsent;
use App\Models\Cctv\CctvViewLog;
use App\Models\School;
use App\Services\Cctv\CctvAccessDecision;
use App\Services\Cctv\CctvAccessService;
use App\Services\Cctv\CctvStreamService;
use App\Traits\AuthorizesParentStudent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Parent live-view of their own child's classroom camera.
 *
 * The highest-liability surface in the module, and the reason Slice 2 exists at
 * all: a parent watching a classroom is also watching other people's children.
 * So this controller decides nothing itself — every request goes through
 * CctvAccessService, which applies all five gates (school switch, camera flag,
 * class match, consent, permitted hours) in one auditable place.
 *
 * Three deliberate choices worth keeping:
 *
 *   - The child is resolved with AuthorizesParentStudent, never
 *     Student::find($request->student_id). That trait exists because the parent
 *     API had a live IDOR; nothing new may reintroduce it.
 *   - Denials return the REASON code. "Closed until 09:00" and "your school has
 *     not enabled this" need different screens, and a denial that cannot explain
 *     itself becomes a support call.
 *   - Cameras closed by the hours window are still LISTED, marked unavailable.
 *     Hiding them makes the feature look broken; showing them tells the truth.
 */
class CctvController extends Controller
{
    use AuthorizesParentStudent;

    public function __construct(
        private readonly CctvAccessService $access,
        private readonly CctvStreamService $streams,
    ) {
    }

    /**
     * Cameras this child's parent may see, plus the consent state the app needs
     * to decide whether to show the policy sheet before the first play.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['student_id' => 'required|exists:students,id']);

        $user = $request->user();
        $student = $this->authorizeStudent($request, ['currentSession']);
        $school = School::find($user->school_id);

        $consentRequired = (bool) ($school?->cctv_parent_consent_required ?? true);
        $cameras = $this->access->parentCamerasFor($user, $student);
        $now = $school ? $this->access->schoolNow($school) : now();

        return response()->json([
            'enabled'          => (bool) ($school?->cctv_parent_view_enabled),
            'consent_required' => $consentRequired,
            'consent_given'    => CctvParentConsent::isAcceptedBy($user),
            'policy_version'   => CctvParentConsent::POLICY_VERSION,
            'policy_text'      => $this->policyText(),
            'cameras'          => $cameras->map(function ($camera) use ($now) {
                $open = $camera->isWithinParentWindow($now);

                return [
                    'id'            => $camera->id,
                    'name'          => $camera->cctv_label,
                    'class_name'    => $camera->schoolClass?->name,
                    'section_name'  => $camera->section?->name,
                    'is_online'     => $camera->is_online,
                    'window_label'  => $camera->parent_window_label,
                    // Both flags, because "the school closed viewing until 9am"
                    // and "the camera is unplugged" are different problems and
                    // the app should say which one it is.
                    'is_open_now'   => $open,
                    'available'     => $open && $camera->is_online && (bool) $camera->stream_key,
                ];
            })->values(),
        ]);
    }

    /**
     * Open an authorised, logged, short-lived live view.
     */
    public function watch(Request $request, int $id): JsonResponse
    {
        $request->validate(['student_id' => 'required|exists:students,id']);

        $user = $request->user();
        $student = $this->authorizeStudent($request, ['currentSession']);

        $decision = $this->access->decideForParent($user, $student, $id);

        if (!$decision->allowed) {
            return response()->json([
                'message' => $decision->message,
                'reason'  => $decision->code,
            ], $decision->status());
        }

        $session = $this->streams->openView(
            $decision->camera,
            $user,
            CctvViewLog::VIEWER_PARENT,
            $request,
            $student
        );

        return response()->json([
            'id'        => $decision->camera->id,
            'name'      => $decision->camera->cctv_label,
            'is_online' => $decision->camera->is_online,
            'heartbeat_seconds' => CctvStreamService::HEARTBEAT_SECONDS,
        ] + $session);
    }

    /**
     * Re-mint the token for a view already running.
     *
     * Re-runs the full decision rather than trusting the open session — a
     * parent's window closes at a fixed time, and a renew that skipped the check
     * would let a view started at 15:29 run all evening.
     */
    public function renew(Request $request, int $id): JsonResponse
    {
        $request->validate(['student_id' => 'required|exists:students,id']);

        $user = $request->user();
        $student = $this->authorizeStudent($request, ['currentSession']);

        $decision = $this->access->decideForParent($user, $student, $id);

        if (!$decision->allowed) {
            // Close the session too: the app is about to lose the picture, and
            // the log should show the view ending here rather than drifting
            // until the reaper notices.
            if ($logId = $request->integer('view_log_id')) {
                $this->streams->closeView($logId, $user);
            }

            return response()->json([
                'message' => $decision->message,
                'reason'  => $decision->code,
            ], $decision->status());
        }

        return response()->json($this->streams->renew(
            $decision->camera,
            $user,
            CctvViewLog::VIEWER_PARENT,
            $request,
            $request->integer('view_log_id') ?: null
        ));
    }

    public function heartbeat(Request $request, int $viewLogId): JsonResponse
    {
        return response()->json([
            'ok' => $this->streams->heartbeat($viewLogId, $request->user()),
        ]);
    }

    public function close(Request $request, int $viewLogId): JsonResponse
    {
        return response()->json([
            'ok' => $this->streams->closeView($viewLogId, $request->user()),
        ]);
    }

    /**
     * Record the parent's acknowledgement of the viewing policy.
     *
     * Versioned, so a materially changed policy re-prompts instead of being
     * silently inherited from an older acceptance.
     */
    public function consent(Request $request): JsonResponse
    {
        $consent = CctvParentConsent::accept(
            $request->user(),
            $request->ip(),
            $request->userAgent()
        );

        return response()->json([
            'message'        => 'Thank you — you can now open the live view.',
            'consent_given'  => true,
            'policy_version' => $consent->policy_version,
        ]);
    }

    /**
     * The text a parent acknowledges. Kept beside POLICY_VERSION so the two
     * cannot drift — changing the words without bumping the version would leave
     * parents consenting to something they never read.
     */
    private function policyText(): string
    {
        return implode("\n", [
            'Live camera viewing is provided so you can check in on your child’s classroom during school hours.',
            '',
            '• You see LIVE video only. Recording, screenshots, downloading or re-sharing are not provided and are not permitted.',
            '• A classroom camera also shows other families’ children. Treat what you see as private.',
            '• Every view is logged — which camera, when, and for how long — and is visible to the school.',
            '• Viewing is available only during the hours the school has set, and the school may switch it off at any time.',
        ]);
    }
}

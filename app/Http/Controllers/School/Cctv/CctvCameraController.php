<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Cctv;

use App\Http\Controllers\Controller;
use App\Models\Cctv\CctvStreamToken;
use App\Models\School;
use App\Models\School\BiometricDevice;
use App\Models\SchoolClass;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Camera CCTV settings — where a school decides what each camera covers and,
 * critically, whether parents may look through it.
 *
 * Split from the wall (cctv.view) under its own `cctv.manage` permission on
 * purpose: being trusted to WATCH the cameras is not the same as being trusted
 * to OPEN THE SCHOOL UP to parents. The second is a policy decision with legal
 * weight — parents watching a classroom see other people's children — so it
 * carries its own grant.
 *
 * This page is also where the school-wide master switch lives. A parent needs
 * BOTH that switch and the per-camera flag; either one off means no parent
 * sees anything, which is the fail-safe direction.
 */
class CctvCameraController extends Controller
{
    public function index(): View
    {
        $schoolId = Auth::user()->school_id;

        $cameras = BiometricDevice::query()
            ->where('school_id', $schoolId)
            ->cameras()
            ->with(['schoolClass', 'section'])
            ->orderBy('name')
            ->get();

        $classes = SchoolClass::orderedByLevel()->get();
        // Ordering sections by name alone interleaves every class's "A" before
        // every "B". Order by the owning class first (SchoolScope qualifies its
        // predicate as sections.school_id, so this join is unambiguous), then by
        // section name. Not grouped, so the bare expression is correct here.
        $sections = Section::query()->with('schoolClass')
            ->join('school_classes', 'sections.school_class_id', '=', 'school_classes.id')
            ->select('sections.*')
            ->orderByRaw(SchoolClass::levelOrderSql())
            ->orderBy('sections.name')
            ->get();
        $school = School::find($schoolId);

        return view('school.cctv.cameras', compact('cameras', 'classes', 'sections', 'school'));
    }

    /**
     * Save one camera's CCTV settings.
     *
     * Return type is RedirectResponse|JsonResponse, not the bare hint: the drawer
     * submits over AJAX and expects JSON, and a controller typed to only one of
     * them 500s every drawer submit in a way `php -l` will not catch.
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $camera = BiometricDevice::query()
            ->where('school_id', Auth::user()->school_id)
            ->cameras()
            ->findOrFail($id);

        $data = $request->validate([
            'school_class_id'    => ['nullable', 'integer', 'exists:school_classes,id'],
            'section_id'         => ['nullable', 'integer', 'exists:sections,id'],
            'location'           => ['nullable', 'string', 'max:120'],
            'zone'               => ['nullable', 'string', 'max:120'],
            'is_cctv_enabled'    => ['nullable', 'boolean'],
            'is_parent_viewable' => ['nullable', 'boolean'],
            'parent_view_start'  => ['nullable', 'date_format:H:i'],
            'parent_view_end'    => ['nullable', 'date_format:H:i'],
        ]);

        // Unchecked checkboxes are simply absent from the post body, so an
        // explicit cast is what actually turns a flag OFF.
        $data['is_cctv_enabled'] = $request->boolean('is_cctv_enabled');
        $data['is_parent_viewable'] = $request->boolean('is_parent_viewable');

        // A section must belong to the chosen class, or the camera would be
        // scoped to a section whose families are in a different class entirely.
        if (!empty($data['section_id'])) {
            $section = Section::find($data['section_id']);
            if (!$section || (int) $section->school_class_id !== (int) ($data['school_class_id'] ?? 0)) {
                $data['section_id'] = null;
            }
        }

        // Parent viewing is meaningless without a class — the whole parent gate
        // is "does this camera's class match my child's?". Refuse silently
        // enabling a flag that can never grant access.
        if ($data['is_parent_viewable'] && empty($data['school_class_id'])) {
            $message = 'Assign a class before opening this camera to parents.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->with('error', $message);
        }

        // Half a window is not a window. Keep both or neither, so the
        // permitted-hours check never falls back to "always open" by accident.
        if (empty($data['parent_view_start']) || empty($data['parent_view_end'])) {
            $data['parent_view_start'] = null;
            $data['parent_view_end'] = null;
        }

        $wasParentViewable = $camera->is_parent_viewable;

        $camera->update($data);

        // Turning parent access off must stop viewers who are ALREADY watching,
        // not merely stop new ones. Without this, a camera "closed" at 3pm keeps
        // streaming to whoever opened it at 2:59.
        if ($wasParentViewable && !$camera->is_parent_viewable) {
            $this->revokeParentSessions($camera);
        }

        $message = 'Camera settings saved.';

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'camera_id' => $camera->id])
            : back()->with('success', $message);
    }

    /**
     * The school-wide parent-viewing policy.
     *
     * Turning the master switch off is the school's emergency brake, so it also
     * kills every parent session in flight rather than waiting for tokens to
     * expire on their own.
     */
    public function updatePolicy(Request $request): RedirectResponse|JsonResponse
    {
        $school = School::findOrFail(Auth::user()->school_id);

        $wasEnabled = (bool) $school->cctv_parent_view_enabled;

        $school->update([
            'cctv_parent_view_enabled'     => $request->boolean('cctv_parent_view_enabled'),
            'cctv_parent_consent_required' => $request->boolean('cctv_parent_consent_required'),
        ]);

        if ($wasEnabled && !$school->cctv_parent_view_enabled) {
            BiometricDevice::query()
                ->where('school_id', $school->id)
                ->cameras()
                ->get()
                ->each(fn ($camera) => $this->revokeParentSessions($camera));
        }

        $message = 'Parent viewing policy updated.';

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->with('success', $message);
    }

    /**
     * Kill live parent sessions on a camera: revoke the tokens (so the media
     * server stops serving segments) and close the log rows (so the audit shows
     * the session actually ended).
     */
    private function revokeParentSessions(BiometricDevice $camera): void
    {
        $tokens = CctvStreamToken::query()
            ->where('device_id', $camera->id)
            ->where('viewer_type', 'parent')
            ->whereNull('revoked_at')
            ->with('viewLog')
            ->get();

        foreach ($tokens as $token) {
            $token->revoke();

            $log = $token->viewLog;
            if ($log && $log->ended_at === null) {
                $log->close();
            }
        }
    }
}

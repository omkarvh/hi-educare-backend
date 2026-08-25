<?php

declare(strict_types=1);

namespace App\Services\Cctv;

use App\Models\Cctv\CctvParentConsent;
use App\Models\School;
use App\Models\School\BiometricDevice;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * THE authority on who may watch which camera.
 *
 * Every CCTV surface — the admin wall, the teacher's scoped wall, the parent
 * app, the stream-token mint — asks this class and nothing else. That is the
 * whole point: access rules for live video of children must have exactly one
 * implementation to audit, not one per controller that drifts apart.
 *
 * The three viewer tiers:
 *
 *   admin  (cctv.view)      → every CCTV-enabled camera in their own school.
 *   staff  (cctv.view.own)  → cameras assigned to a class/section they teach.
 *                             A section-pinned camera needs a section match; a
 *                             class-level camera needs any section of that class.
 *   parent (no permission)  → the narrowest path, and the only one with five
 *                             independent gates, ALL of which must pass:
 *                               1. the school's master switch is on
 *                               2. the camera is individually opted in
 *                               3. the camera's class matches the child's class
 *                               4. the parent has accepted the current policy
 *                               5. now (in the SCHOOL's timezone) is inside the
 *                                  camera's permitted-hours window
 *
 * Tenancy: every query starts `where('school_id', …)`. The legacy biometric
 * camera controls have a documented cross-tenant IDOR; nothing here inherits
 * that pattern. Note that BiometricDevice does NOT use BelongsToSchool, so the
 * scope is never implicit — it is written out every time on purpose.
 */
class CctvAccessService
{
    // ------------------------------------------------------------------
    // Staff-side (wall, status, admin watch)
    // ------------------------------------------------------------------

    /**
     * The cameras this staff user may see on the wall.
     *
     * Returns an empty collection rather than throwing when the user holds
     * neither permission — the route middleware is what rejects them; this is
     * only about which tiles to draw.
     */
    public function camerasFor(User $user): Collection
    {
        $query = BiometricDevice::query()
            ->where('school_id', $user->school_id)
            ->cctvEnabled()
            ->with(['schoolClass', 'section'])
            ->orderByRaw('COALESCE(zone, "") asc')
            ->orderBy('name');

        if ($user->can('cctv.view')) {
            return $query->get();
        }

        if ($user->can('cctv.view.own')) {
            return $query->where(fn ($q) => $this->applyStaffScope($q, $user))->get();
        }

        return BiometricDevice::query()->whereRaw('1 = 0')->get();
    }

    /**
     * Resolve one camera for a staff viewer, or null if it is not theirs to see.
     *
     * Null (rather than a decision object) because a staff miss is a 404: unlike
     * a parent, a teacher has no legitimate expectation that a given camera id
     * exists at all, and confirming it would leak the school's camera map.
     */
    public function findCameraForStaff(User $user, int $cameraId): ?BiometricDevice
    {
        return $this->camerasFor($user)->firstWhere('id', $cameraId);
    }

    /**
     * Narrow a camera query to the classes/sections a staff member teaches.
     *
     * Assignments come from Staff::getRelatedSectionIds() — the timetable, the
     * section_subject_staff pivot, and posts held as class coordinator or
     * section in-charge. A camera is in scope when it is pinned to one of those
     * sections, or pinned to the CLASS of one of them without a section of its
     * own.
     */
    private function applyStaffScope($query, User $user): void
    {
        $staff = $user->staff;

        if (!$staff) {
            $query->whereRaw('1 = 0');
            return;
        }

        $sectionIds = $staff->getRelatedSectionIds();

        if ($sectionIds->isEmpty()) {
            $query->whereRaw('1 = 0');
            return;
        }

        $classIds = DB::table('sections')
            ->whereIn('id', $sectionIds)
            ->pluck('school_class_id')
            ->unique()
            ->values();

        $query->where(function ($q) use ($sectionIds, $classIds) {
            $q->whereIn('section_id', $sectionIds)
                ->orWhere(function ($q2) use ($classIds) {
                    $q2->whereNull('section_id')->whereIn('school_class_id', $classIds);
                });
        });
    }

    // ------------------------------------------------------------------
    // Parent-side
    // ------------------------------------------------------------------

    /**
     * Every camera a parent could POSSIBLY see for this child — including the
     * ones currently closed by the hours window.
     *
     * Closed-but-listed is deliberate. Hiding a camera outside its window makes
     * the feature look broken ("it was there yesterday"); showing it with
     * "Available 09:00 – 15:30" tells the parent the truth and stops the
     * support call. The hours gate is still enforced server-side in
     * `decideForParent` — the list is UI, not access.
     */
    public function parentCamerasFor(User $user, Student $student): Collection
    {
        $school = $this->schoolOf($user);

        if (!$school || !$school->cctv_parent_view_enabled) {
            return BiometricDevice::query()->whereRaw('1 = 0')->get();
        }

        $classId = $student->currentClassId();
        $sectionId = $student->currentSectionId();

        if (!$classId) {
            return BiometricDevice::query()->whereRaw('1 = 0')->get();
        }

        return BiometricDevice::query()
            ->where('school_id', $user->school_id)
            ->cctvEnabled()
            ->where('is_parent_viewable', true)
            ->where('school_class_id', $classId)
            // A camera pinned to a specific section is only for that section's
            // families; one with no section covers the whole class.
            ->where(fn ($q) => $q->whereNull('section_id')->orWhere('section_id', $sectionId))
            ->with(['schoolClass', 'section'])
            ->orderBy('name')
            ->get();
    }

    /**
     * The full parent decision for one camera. All five gates, in the order a
     * parent would ask about them.
     */
    public function decideForParent(User $user, Student $student, int $cameraId): CctvAccessDecision
    {
        $school = $this->schoolOf($user);

        if (!$school || !$school->cctv_parent_view_enabled) {
            return CctvAccessDecision::deny(
                CctvAccessDecision::SCHOOL_DISABLED,
                'Your school has not enabled live camera viewing for parents.'
            );
        }

        // Tenant + type scoped. A miss here is genuinely "no such camera".
        $camera = BiometricDevice::query()
            ->where('school_id', $user->school_id)
            ->cctvEnabled()
            ->with(['schoolClass', 'section'])
            ->find($cameraId);

        if (!$camera) {
            return CctvAccessDecision::deny(
                CctvAccessDecision::FORBIDDEN,
                'This camera is not available.'
            );
        }

        if (!$camera->is_parent_viewable) {
            return CctvAccessDecision::deny(
                CctvAccessDecision::NOT_PARENT_VIEWABLE,
                'This camera is not open to parents.',
                $camera
            );
        }

        $classId = $student->currentClassId();

        if (!$classId || $camera->school_class_id !== $classId) {
            return CctvAccessDecision::deny(
                CctvAccessDecision::NOT_YOUR_CLASS,
                'This camera does not cover your child’s class.',
                $camera
            );
        }

        if ($camera->section_id && $camera->section_id !== $student->currentSectionId()) {
            return CctvAccessDecision::deny(
                CctvAccessDecision::NOT_YOUR_CLASS,
                'This camera does not cover your child’s section.',
                $camera
            );
        }

        if ($school->cctv_parent_consent_required && !CctvParentConsent::isAcceptedBy($user)) {
            return CctvAccessDecision::deny(
                CctvAccessDecision::CONSENT_REQUIRED,
                'Please review and accept the camera viewing policy first.',
                $camera
            );
        }

        if (!$camera->isWithinParentWindow($this->schoolNow($school))) {
            return CctvAccessDecision::deny(
                CctvAccessDecision::OUTSIDE_HOURS,
                $camera->parent_window_label
                    ? "Live view is available between {$camera->parent_window_label}."
                    : 'Live view is closed right now.',
                $camera
            );
        }

        if (!$camera->stream_key) {
            return CctvAccessDecision::deny(
                CctvAccessDecision::NO_STREAM,
                'This camera has no live stream configured yet.',
                $camera
            );
        }

        return CctvAccessDecision::allow($camera);
    }

    // ------------------------------------------------------------------
    // Shared helpers
    // ------------------------------------------------------------------

    /**
     * "Now" on the SCHOOL's clock.
     *
     * The permitted-hours window is a promise made in local school time ("you
     * can look in during lunch"). Evaluating it against the server's timezone
     * silently shifts every school's window — the same class of bug that made
     * the daily account summary report all zeros.
     */
    public function schoolNow(School $school): Carbon
    {
        return Carbon::now($school->timezone ?: config('app.timezone'));
    }

    private function schoolOf(User $user): ?School
    {
        return $user->school_id ? School::find($user->school_id) : null;
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Ptm;

use App\Http\Controllers\Controller;
use App\Models\PtmInvitation;
use App\Models\PtmMeeting;
use App\Models\PtmRemark;
use App\Models\Staff;
use App\Models\StudentSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Day-of recording for a PTM: parent attendance + per-student remarks.
 *
 * Reachable by admins and by teachers (who lack ptm.meeting.manage and so cannot
 * see the scheduling screens). Teachers are scoped to meetings/students within
 * their allotment, and may only edit their own remarks — mirroring the Classwork
 * RBAC pattern.
 */
class PtmRecordController extends Controller
{
    private const ATTENDANCE_STATUSES = ['pending', 'present', 'absent', 'rescheduled'];

    /** List meetings the current user may record against. */
    public function index(Request $request): View
    {
        $query = PtmMeeting::with(['schoolClass', 'section'])
            ->withCount('invitations')
            ->withCount(['invitations as present_count' => fn ($q) => $q->where('attendance_status', 'present')])
            ->orderByDesc('meeting_date');

        if ($staff = $this->restrictedStaff()) {
            $sectionIds = $staff->getAllottedSectionIds();
            $classIds = $staff->getAllottedClassIds();
            $query->where(function ($q) use ($sectionIds, $classIds) {
                $q->where('scope', 'school')
                    ->orWhere(fn ($q2) => $q2->where('scope', 'section')->whereIn('section_id', $sectionIds))
                    ->orWhere(fn ($q2) => $q2->where('scope', 'class')->whereIn('school_class_id', $classIds));
            });
        }

        $meetings = $query->paginate(20);

        return view('school.ptm.record.index', compact('meetings'));
    }

    /** The recording roster for one meeting. */
    public function show(PtmMeeting $meeting): View
    {
        $this->authorizeMeetingAccess($meeting);
        $meeting->load(['schoolClass', 'section']);

        $invitations = $this->rosterQuery($meeting)->orderBy('slot_time')->get();

        $canAttendance = Auth::user()->can('ptm.attendance.manage');
        $canRemark = Auth::user()->can('ptm.remark.manage');
        $staffId = optional($this->restrictedStaff())->id; // null for admins

        return view('school.ptm.record.show', compact('meeting', 'invitations', 'canAttendance', 'canRemark', 'staffId'));
    }

    /** Persist attendance and/or remarks for the rows the user is allowed to touch. */
    public function save(Request $request, PtmMeeting $meeting): RedirectResponse
    {
        $this->authorizeMeetingAccess($meeting);

        $user = Auth::user();
        $canAttendance = $user->can('ptm.attendance.manage');
        $canRemark = $user->can('ptm.remark.manage');
        $staff = $this->restrictedStaff();

        $rows = (array) $request->input('rows', []);
        $allowedIds = $this->rosterQuery($meeting)->pluck('id', 'id'); // teacher-scoped allowlist

        $attendanceSaved = 0;
        $remarksSaved = 0;

        DB::transaction(function () use ($rows, $allowedIds, $meeting, $canAttendance, $canRemark, $staff, &$attendanceSaved, &$remarksSaved) {
            foreach ($rows as $invitationId => $data) {
                if (!isset($allowedIds[$invitationId])) {
                    continue; // outside this user's scope — silently skip
                }
                $invitation = PtmInvitation::where('ptm_meeting_id', $meeting->id)->find($invitationId);
                if (!$invitation) {
                    continue;
                }

                if ($canAttendance && isset($data['attendance_status'])
                    && in_array($data['attendance_status'], self::ATTENDANCE_STATUSES, true)) {
                    $status = $data['attendance_status'];
                    $invitation->attendance_status = $status;
                    $invitation->checked_in_at = $status === 'present'
                        ? ($invitation->checked_in_at ?? now())
                        : null;
                    $invitation->recorded_by = $staff?->id ?? $invitation->recorded_by;
                    $invitation->save();
                    $attendanceSaved++;
                }

                if ($canRemark && $this->hasRemarkInput($data)) {
                    if ($this->saveRemark($meeting, $invitation, $data, $staff)) {
                        $remarksSaved++;
                    }
                }
            }
        });

        return back()->with('success', "Saved {$attendanceSaved} attendance update(s) and {$remarksSaved} remark(s).");
    }

    // ------------------------------------------------------------------

    private function saveRemark(PtmMeeting $meeting, PtmInvitation $invitation, array $data, ?Staff $staff): bool
    {
        $remark = PtmRemark::where('ptm_invitation_id', $invitation->id)->first();

        // Restricted teachers may only edit their own remark rows.
        if ($remark && $staff && (int) $remark->staff_id !== (int) $staff->id) {
            return false;
        }

        $payload = [
            'performance_remark' => $data['performance_remark'] ?? null,
            'attendance_remark'  => $data['attendance_remark'] ?? null,
            'behaviour_remark'   => $data['behaviour_remark'] ?? null,
            'overall_rating'     => $this->normaliseRating($data['overall_rating'] ?? null),
            'visible_to_parent'  => !empty($data['visible_to_parent']),
        ];

        if ($remark) {
            $remark->update($payload);

            return true;
        }

        PtmRemark::create(array_merge($payload, [
            'school_id'           => $meeting->school_id,
            'ptm_meeting_id'      => $meeting->id,
            'ptm_invitation_id'   => $invitation->id,
            'student_id'          => $invitation->student_id,
            'staff_id'            => $staff?->id,
            'academic_session_id' => $meeting->academic_session_id,
        ]));

        return true;
    }

    private function hasRemarkInput(array $data): bool
    {
        return filled($data['performance_remark'] ?? null)
            || filled($data['attendance_remark'] ?? null)
            || filled($data['behaviour_remark'] ?? null)
            || filled($data['overall_rating'] ?? null);
    }

    private function normaliseRating($value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $rating = (int) $value;

        return ($rating >= 1 && $rating <= 5) ? $rating : null;
    }

    /** The current teacher's Staff, or null for admins / non-teachers. */
    private function restrictedStaff(): ?Staff
    {
        $user = Auth::user();

        return ($user->user_type === 'teacher' && $user->staff) ? $user->staff : null;
    }

    /** Abort if a restricted teacher opens a meeting outside their allotment. */
    private function authorizeMeetingAccess(PtmMeeting $meeting): void
    {
        $staff = $this->restrictedStaff();
        if (!$staff) {
            return; // admins see everything in their school (BelongsToSchool scope)
        }

        $allowed = match ($meeting->scope) {
            'section' => $meeting->section_id && $staff->getAllottedSectionIds()->contains($meeting->section_id),
            'class'   => $meeting->school_class_id && $staff->getAllottedClassIds()->contains($meeting->school_class_id),
            'school'  => $staff->getAllottedSectionIds()->isNotEmpty(),
            default   => false,
        };

        abort_unless($allowed, 403, 'This meeting is outside your allotted classes.');
    }

    /**
     * Roster invitations the current user may record. Teachers are limited to
     * students enrolled (in the meeting's session) in their allotted sections.
     */
    private function rosterQuery(PtmMeeting $meeting)
    {
        $query = $meeting->invitations()
            ->with(['student:id,first_name,last_name,roll_no,admission_no', 'remark']);

        if ($staff = $this->restrictedStaff()) {
            $studentIds = StudentSession::query()
                ->when($meeting->academic_session_id, fn ($q) => $q->where('academic_session_id', $meeting->academic_session_id))
                ->whereIn('section_id', $staff->getAllottedSectionIds())
                ->pluck('student_id');
            $query->whereIn('student_id', $studentIds);
        }

        return $query;
    }
}

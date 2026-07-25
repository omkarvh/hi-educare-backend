<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Parent;

use App\Http\Controllers\Controller;
use App\Models\PtmFeedback;
use App\Models\PtmInvitation;
use App\Models\PtmMeeting;
use App\Models\PtmRemark;
use App\Models\Student;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Mobile API view of Parent–Teacher Meetings for the active child.
 *
 * Mirrors the web parent panel (App\Http\Controllers\Parent\PtmController):
 * only announced meetings are visible, remarks are shown only when the teacher
 * flagged them visible_to_parent, and feedback is keyed to the logged-in user.
 * Everything is scoped to the active child + the parent's school.
 */
class PtmController extends Controller
{
    /** Statuses a guardian is allowed to see (i.e. announced meetings). */
    private const VISIBLE_STATUSES = ['notified', 'in_progress', 'completed'];

    /**
     * List the active child's PTM invitations for announced meetings.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['student_id' => 'required|integer|exists:students,id']);

        $student = $this->authorizeStudent($request);

        // Current academic session only (ptm_meetings carry the FK).
        $sessionId = app(\App\Services\Academic\AcademicYearService::class)->currentOrNull()?->id;

        $invitations = PtmInvitation::with(['meeting.schoolClass', 'meeting.section'])
            ->where('student_id', $student->id)
            ->whereHas('meeting', fn ($q) => $q->whereIn('status', self::VISIBLE_STATUSES)
                ->when($sessionId, fn ($qq) => $qq->where('academic_session_id', $sessionId)))
            ->get()
            ->sortByDesc(fn ($inv) => optional($inv->meeting)->meeting_date)
            ->values();

        $data = $invitations->map(function (PtmInvitation $inv) {
            $meeting = $inv->meeting;

            return [
                'invitation_id'       => $inv->id,
                'meeting_id'          => $meeting?->id,
                'title'               => $meeting?->title,
                'description'         => $meeting?->description,
                'meeting_date'        => optional($meeting?->meeting_date)->format('d M, Y'),
                'start_time'          => $meeting?->start_time,
                'end_time'            => $meeting?->end_time,
                'mode'                => $meeting?->mode,
                'venue'               => $meeting?->venue,
                'online_link'         => $meeting?->online_link,
                'status'              => $meeting?->status,
                'class_name'          => $meeting?->schoolClass?->name,
                'section_name'        => $meeting?->section?->name,
                'slot_time'           => $inv->slot_time,
                'attendance_status'   => $inv->attendance_status,
                'notification_status' => $inv->notification_status,
            ];
        });

        return response()->json(['data' => $data]);
    }

    /**
     * Meeting detail: visible teacher remarks + the parent's own feedback.
     */
    public function show(Request $request, PtmMeeting $meeting): JsonResponse
    {
        $request->validate(['student_id' => 'required|integer|exists:students,id']);

        $student = $this->authorizeStudent($request);
        $this->invitationOrFail($meeting, $student->id);

        $remarks = PtmRemark::with('staff.user')
            ->where('ptm_meeting_id', $meeting->id)
            ->where('student_id', $student->id)
            ->where('visible_to_parent', true)
            ->get()
            ->map(fn (PtmRemark $r) => [
                'id'                 => $r->id,
                'teacher_name'       => $r->staff?->user?->name ?? 'Teacher',
                'performance_remark' => $r->performance_remark,
                'attendance_remark'  => $r->attendance_remark,
                'behaviour_remark'   => $r->behaviour_remark,
                'overall_rating'     => $r->overall_rating,
            ]);

        $feedback = PtmFeedback::where('ptm_meeting_id', $meeting->id)
            ->where('student_id', $student->id)
            ->where('submitted_by_user_id', $request->user()->id)
            ->first();

        return response()->json([
            'data' => [
                'meeting' => [
                    'id'           => $meeting->id,
                    'title'        => $meeting->title,
                    'description'  => $meeting->description,
                    'meeting_date' => optional($meeting->meeting_date)->format('d M, Y'),
                    'start_time'   => $meeting->start_time,
                    'end_time'     => $meeting->end_time,
                    'mode'         => $meeting->mode,
                    'venue'        => $meeting->venue,
                    'online_link'  => $meeting->online_link,
                    'status'       => $meeting->status,
                ],
                'remarks'  => $remarks,
                'feedback' => $feedback ? [
                    'rating'   => $feedback->rating,
                    'comments' => $feedback->comments,
                ] : null,
            ],
        ]);
    }

    /**
     * Create or update the parent's feedback for a meeting.
     */
    public function storeFeedback(Request $request, PtmMeeting $meeting): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|integer|exists:students,id',
            'rating'     => ['nullable', 'integer', 'min:1', 'max:5'],
            'comments'   => ['nullable', 'string', 'max:2000'],
        ]);

        $student = $this->authorizeStudent($request);
        $this->invitationOrFail($meeting, $student->id);

        if (empty($validated['rating']) && blank($validated['comments'] ?? null)) {
            return response()->json([
                'message' => 'Please add a rating or a comment before submitting.',
            ], 422);
        }

        PtmFeedback::updateOrCreate(
            [
                'ptm_meeting_id'       => $meeting->id,
                'student_id'           => $student->id,
                'submitted_by_user_id' => $request->user()->id,
            ],
            [
                'school_id' => $meeting->school_id,
                'rating'    => $validated['rating'] ?? null,
                'comments'  => $validated['comments'] ?? null,
            ]
        );

        return response()->json(['message' => 'Thank you — your feedback has been recorded.']);
    }

    // ------------------------------------------------------------------

    /**
     * Resolve the requested child and confirm it belongs to this guardian.
     * Matches the convention used by the other parent API controllers.
     */
    private function authorizeStudent(Request $request): Student
    {
        $studentId = (int) $request->input('student_id');
        $user = $request->user();

        $student = Student::where('id', $studentId)
            ->where('school_id', $user->school_id)
            ->where(function ($query) use ($user) {
                $query->where('guardian_email', $user->email)
                      ->orWhere('parent_email', $user->email)
                      ->orWhere('student_email', $user->email);
            })
            ->first();

        abort_unless($student !== null, 403, 'Unauthorized or student not found.');

        return $student;
    }

    /** Ensure the active child was actually invited to this announced meeting. */
    private function invitationOrFail(PtmMeeting $meeting, int $studentId): PtmInvitation
    {
        $invitation = PtmInvitation::where('ptm_meeting_id', $meeting->id)
            ->where('student_id', $studentId)
            ->first();

        abort_unless(
            $invitation && in_array($meeting->status, self::VISIBLE_STATUSES, true),
            404,
            'Meeting not found.'
        );

        return $invitation;
    }
}

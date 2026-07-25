<?php

declare(strict_types=1);

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\PtmFeedback;
use App\Models\PtmInvitation;
use App\Models\PtmMeeting;
use App\Models\PtmRemark;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\View\View;

/**
 * Parent portal view of Parent–Teacher Meetings for the active child:
 * meeting list, detail with visible teacher remarks, and a feedback form.
 * Everything is scoped to the active child + the parent's school (SchoolScope).
 */
class PtmController extends Controller
{
    /** Statuses a guardian is allowed to see (i.e. announced meetings). */
    private const VISIBLE_STATUSES = ['notified', 'in_progress', 'completed'];

    public function index(): View
    {
        $student = $this->activeStudent();

        $invitations = PtmInvitation::with(['meeting.schoolClass', 'meeting.section'])
            ->where('student_id', $student->id)
            ->whereHas('meeting', fn ($q) => $q->whereIn('status', self::VISIBLE_STATUSES))
            ->get()
            ->sortByDesc(fn ($inv) => optional($inv->meeting)->meeting_date)
            ->values();

        return view('parent.ptm.index', compact('student', 'invitations'));
    }

    public function show(PtmMeeting $meeting): View
    {
        $student = $this->activeStudent();
        $invitation = $this->invitationOrFail($meeting, $student->id);

        $remarks = PtmRemark::with('staff.user')
            ->where('ptm_meeting_id', $meeting->id)
            ->where('student_id', $student->id)
            ->where('visible_to_parent', true)
            ->get();

        $feedback = PtmFeedback::where('ptm_meeting_id', $meeting->id)
            ->where('student_id', $student->id)
            ->where('submitted_by_user_id', Auth::id())
            ->first();

        return view('parent.ptm.show', compact('meeting', 'student', 'invitation', 'remarks', 'feedback'));
    }

    public function storeFeedback(Request $request, PtmMeeting $meeting): RedirectResponse
    {
        $student = $this->activeStudent();
        $this->invitationOrFail($meeting, $student->id);

        $validated = $request->validate([
            'rating'   => ['nullable', 'integer', 'min:1', 'max:5'],
            'comments' => ['nullable', 'string', 'max:2000'],
        ]);

        if (empty($validated['rating']) && blank($validated['comments'] ?? null)) {
            return back()->with('error', 'Please add a rating or a comment before submitting.');
        }

        PtmFeedback::updateOrCreate(
            [
                'ptm_meeting_id'       => $meeting->id,
                'student_id'           => $student->id,
                'submitted_by_user_id' => Auth::id(),
            ],
            [
                'school_id' => $meeting->school_id,
                'rating'    => $validated['rating'] ?? null,
                'comments'  => $validated['comments'] ?? null,
            ]
        );

        return back()->with('success', 'Thank you — your feedback has been recorded.');
    }

    // ------------------------------------------------------------------

    private function activeStudent(): Student
    {
        return Student::findOrFail(Session::get('active_student_id'));
    }

    /** Ensure the active child was actually invited to this meeting. */
    private function invitationOrFail(PtmMeeting $meeting, int $studentId): PtmInvitation
    {
        $invitation = PtmInvitation::where('ptm_meeting_id', $meeting->id)
            ->where('student_id', $studentId)
            ->first();

        abort_unless($invitation && in_array($meeting->status, self::VISIBLE_STATUSES, true), 404);

        return $invitation;
    }
}

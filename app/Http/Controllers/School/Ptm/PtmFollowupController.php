<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Ptm;

use App\Http\Controllers\Controller;
use App\Models\PtmFollowup;
use App\Models\PtmInvitation;
use App\Models\PtmMeeting;
use App\Models\Staff;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * PTM follow-up / action-plan board. Admins see every follow-up in the school;
 * teachers see those for meetings in their allotment, plus any they created or
 * are assigned, and may only edit/close their own or assigned items.
 */
class PtmFollowupController extends Controller
{
    private const STATUSES = ['open', 'in_progress', 'done', 'cancelled'];

    public function index(Request $request): View
    {
        $query = PtmFollowup::with(['student:id,first_name,last_name', 'meeting:id,title,meeting_date', 'assignee.user'])
            ->latest();

        $this->scopeToUser($query);

        if ($request->filled('status') && in_array($request->status, self::STATUSES, true)) {
            $query->where('status', $request->status);
        }

        $followups = $query->paginate(20)->withQueryString();

        // Counts respect the same scope.
        $countsQuery = PtmFollowup::query();
        $this->scopeToUser($countsQuery);
        $counts = (clone $countsQuery)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $meetings = $this->accessibleMeetings();
        $staff = Staff::with('user')->get();

        return view('school.ptm.followups.index', compact('followups', 'counts', 'meetings', 'staff'));
    }

    /** Roster (invited students) for a meeting — feeds the "new follow-up" student picker. */
    public function roster(Request $request): JsonResponse
    {
        $meeting = PtmMeeting::findOrFail($request->integer('meeting_id'));
        $this->authorizeMeetingAccess($meeting);

        $students = PtmInvitation::with('student:id,first_name,last_name,roll_no')
            ->where('ptm_meeting_id', $meeting->id)
            ->get()
            ->map(fn ($inv) => [
                'id'   => $inv->student_id,
                'name' => trim(($inv->student->first_name ?? '') . ' ' . ($inv->student->last_name ?? '')) . ' (' . ($inv->student->roll_no ?? '—') . ')',
            ])
            ->values();

        return response()->json($students);
    }

    public function store(Request $request): RedirectResponse
    {
        $schoolId = Auth::user()->school_id;
        $validated = $request->validate([
            'ptm_meeting_id' => ['required', Rule::exists('ptm_meetings', 'id')->where('school_id', $schoolId)],
            'student_id'     => ['required', Rule::exists('students', 'id')->where('school_id', $schoolId)],
            'action_plan'    => ['required', 'string', 'max:2000'],
            'assigned_to'    => ['nullable', Rule::exists('staff', 'id')->where('school_id', $schoolId)],
            'due_date'       => ['nullable', 'date'],
        ]);

        $meeting = PtmMeeting::findOrFail($validated['ptm_meeting_id']);
        $this->authorizeMeetingAccess($meeting);

        // The student must actually be on this meeting's roster.
        $onRoster = PtmInvitation::where('ptm_meeting_id', $meeting->id)
            ->where('student_id', $validated['student_id'])->exists();
        abort_unless($onRoster, 422, 'That student is not on this meeting roster.');

        PtmFollowup::create([
            'school_id'      => $schoolId,
            'ptm_meeting_id' => $meeting->id,
            'student_id'     => $validated['student_id'],
            'assigned_to'    => $validated['assigned_to'] ?? null,
            'action_plan'    => $validated['action_plan'],
            'due_date'       => $validated['due_date'] ?? null,
            'status'         => 'open',
            'created_by'     => optional($this->restrictedStaff())->id,
        ]);

        return back()->with('success', 'Follow-up created.');
    }

    public function update(Request $request, PtmFollowup $followup): RedirectResponse
    {
        $this->authorizeOwnership($followup);

        $schoolId = Auth::user()->school_id;
        $validated = $request->validate([
            'action_plan' => ['required', 'string', 'max:2000'],
            'assigned_to' => ['nullable', Rule::exists('staff', 'id')->where('school_id', $schoolId)],
            'due_date'    => ['nullable', 'date'],
            'status'      => ['required', Rule::in(self::STATUSES)],
        ]);

        $validated['completed_at'] = $validated['status'] === 'done'
            ? ($followup->completed_at ?? now())
            : null;

        $followup->update($validated);

        return back()->with('success', 'Follow-up updated.');
    }

    public function destroy(PtmFollowup $followup): RedirectResponse
    {
        $this->authorizeOwnership($followup);
        $followup->delete();

        return back()->with('success', 'Follow-up deleted.');
    }

    // ------------------------------------------------------------------

    private function restrictedStaff(): ?Staff
    {
        $user = Auth::user();

        return ($user->user_type === 'teacher' && $user->staff) ? $user->staff : null;
    }

    private function scopeToUser($query): void
    {
        if (!$staff = $this->restrictedStaff()) {
            return;
        }
        $sectionIds = $staff->getAllottedSectionIds();
        $classIds = $staff->getAllottedClassIds();

        $query->where(function ($q) use ($staff, $sectionIds, $classIds) {
            $q->where('assigned_to', $staff->id)
                ->orWhere('created_by', $staff->id)
                ->orWhereHas('meeting', function ($mq) use ($sectionIds, $classIds) {
                    $mq->where('scope', 'school')
                        ->orWhere(fn ($x) => $x->where('scope', 'section')->whereIn('section_id', $sectionIds))
                        ->orWhere(fn ($x) => $x->where('scope', 'class')->whereIn('school_class_id', $classIds));
                });
        });
    }

    private function accessibleMeetings()
    {
        $query = PtmMeeting::orderByDesc('meeting_date')->limit(100);

        if ($staff = $this->restrictedStaff()) {
            $sectionIds = $staff->getAllottedSectionIds();
            $classIds = $staff->getAllottedClassIds();
            $query->where(function ($q) use ($sectionIds, $classIds) {
                $q->where('scope', 'school')
                    ->orWhere(fn ($x) => $x->where('scope', 'section')->whereIn('section_id', $sectionIds))
                    ->orWhere(fn ($x) => $x->where('scope', 'class')->whereIn('school_class_id', $classIds));
            });
        }

        return $query->get(['id', 'title', 'meeting_date']);
    }

    private function authorizeMeetingAccess(PtmMeeting $meeting): void
    {
        $staff = $this->restrictedStaff();
        if (!$staff) {
            return;
        }
        $allowed = match ($meeting->scope) {
            'section' => $meeting->section_id && $staff->getAllottedSectionIds()->contains($meeting->section_id),
            'class'   => $meeting->school_class_id && $staff->getAllottedClassIds()->contains($meeting->school_class_id),
            'school'  => $staff->getAllottedSectionIds()->isNotEmpty(),
            default   => false,
        };
        abort_unless($allowed, 403, 'This meeting is outside your allotted classes.');
    }

    /** Restricted teachers may only touch follow-ups they created or are assigned. */
    private function authorizeOwnership(PtmFollowup $followup): void
    {
        $staff = $this->restrictedStaff();
        if (!$staff) {
            return; // admin
        }
        $own = (int) $followup->created_by === (int) $staff->id
            || (int) $followup->assigned_to === (int) $staff->id;
        abort_unless($own, 403, 'You can only manage your own or assigned follow-ups.');
    }
}

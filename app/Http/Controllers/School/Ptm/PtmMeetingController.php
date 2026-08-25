<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Ptm;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\PtmInvitation;
use App\Models\PtmMeeting;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentSession;
use App\Services\Ptm\PtmInvitationService;
use App\Support\AcademicContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PtmMeetingController extends Controller
{
    /** Valid status transitions for guard rails. */
    private const STATUSES = ['draft', 'scheduled', 'notified', 'in_progress', 'completed', 'cancelled'];

    /**
     * Allowed status moves (current => permitted next states, self-transition always ok).
     * Stops illegal jumps like completed→draft or cancelled→notified from the edit form.
     */
    private const TRANSITIONS = [
        'draft'       => ['draft', 'scheduled', 'cancelled'],
        'scheduled'   => ['scheduled', 'notified', 'in_progress', 'completed', 'cancelled'],
        'notified'    => ['notified', 'in_progress', 'completed', 'cancelled'],
        'in_progress' => ['in_progress', 'completed', 'cancelled'],
        'completed'   => ['completed', 'in_progress'], // reopen for corrections only
        'cancelled'   => ['cancelled', 'draft', 'scheduled'], // un-cancel back to planning
    ];

    public function index(Request $request): View
    {
        $query = PtmMeeting::with(['schoolClass', 'section'])
            ->withCount(['invitations', 'remarks'])
            ->withCount(['invitations as present_count' => fn ($q) => $q->where('attendance_status', 'present')]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('class_id')) {
            $query->where('school_class_id', $request->class_id);
        }
        if ($request->filled('from')) {
            $query->whereDate('meeting_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('meeting_date', '<=', $request->to);
        }

        $meetings = $query->orderByDesc('meeting_date')->paginate(20)->withQueryString();
        $classes = SchoolClass::orderedByLevel()->get();

        return view('school.ptm.meetings.index', compact('meetings', 'classes'));
    }

    public function create(): View
    {
        $classes = SchoolClass::orderedByLevel()->get();
        $meeting = new PtmMeeting(['scope' => 'class', 'mode' => 'in_person', 'status' => 'draft']);

        return view('school.ptm.meetings.create', compact('classes', 'meeting'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateMeeting($request);

        $validated['academic_session_id'] = $this->resolveSessionId();
        $validated['created_by'] = optional(auth()->user())->staff->id ?? null;
        // New meetings begin as draft unless the admin explicitly scheduled them.
        $validated['status'] = $validated['status'] ?? 'draft';

        $meeting = PtmMeeting::create($validated);

        // Optionally build the guardian roster immediately.
        $generated = 0;
        if ($request->boolean('generate_roster')) {
            $generated = $this->buildRoster($meeting);
            if ($meeting->status === 'draft') {
                $meeting->update(['status' => 'scheduled']);
            }
        }

        return redirect()
            ->route('school.ptm.meetings.show', $meeting)
            ->with('success', "Meeting created." . ($generated ? " Roster built with {$generated} guardian(s)." : ''));
    }

    public function show(PtmMeeting $meeting): View
    {
        $meeting->load(['schoolClass', 'section', 'academicSession', 'creator.user']);

        $invitations = $meeting->invitations()
            ->with(['student:id,first_name,last_name,roll_no,admission_no'])
            ->orderBy('slot_time')
            ->paginate(50);

        $summary = [
            'invited'   => $meeting->invitations()->count(),
            'present'   => $meeting->invitations()->where('attendance_status', 'present')->count(),
            'absent'    => $meeting->invitations()->where('attendance_status', 'absent')->count(),
            'pending'   => $meeting->invitations()->where('attendance_status', 'pending')->count(),
            'remarked'  => $meeting->remarks()->distinct('student_id')->count('student_id'),
            'followups' => $meeting->followups()->count(),
        ];

        $invitePreview = app(PtmInvitationService::class)->preview($meeting);

        return view('school.ptm.meetings.show', compact('meeting', 'invitations', 'summary', 'invitePreview'));
    }

    /**
     * Send invitations to all not-yet-notified guardians. Hard-blocked: the whole
     * batch is refused unless the wallet covers the full estimated cost.
     */
    public function sendInvitations(PtmMeeting $meeting): RedirectResponse
    {
        $result = app(PtmInvitationService::class)->send($meeting);

        if ($result['blocked']) {
            return back()->with('error', $this->blockedMessage($result));
        }

        return back()->with('success', "Invitations sent to {$result['sent']} guardian(s).");
    }

    private function blockedMessage(array $result): string
    {
        return match ($result['reason']) {
            'not_configured'        => 'PTM notifications are not configured. Enable a channel in Settings → Notifications first.',
            'no_pending_recipients' => 'No guardians are pending an invitation. Build or refresh the roster first.',
            'no_channel_enabled'    => 'No delivery channel is enabled for PTM invitations (check Settings → Notifications).',
            'meeting_closed'        => 'This meeting is completed or cancelled — invitations can no longer be sent.',
            'send_in_progress'      => 'Another invitation send for this meeting is already in progress. Please wait a moment and refresh.',
            'insufficient_balance'  => "Your communication wallet can't cover the full batch ({$result['currency']} {$result['total']}). Top up the wallet and try again — no messages were sent.",
            'unpriced_channel'      => 'These invitations would be billed to your communication wallet, but there is no active rate for one of the channels, so the cost cannot be worked out. Nothing was sent. Ask the platform administrator to set a rate card.',
            default                 => 'Invitations could not be sent.',
        };
    }

    public function edit(PtmMeeting $meeting): View
    {
        $classes = SchoolClass::orderedByLevel()->get();

        return view('school.ptm.meetings.edit', compact('meeting', 'classes'));
    }

    public function update(Request $request, PtmMeeting $meeting): RedirectResponse
    {
        $validated = $this->validateMeeting($request, true);

        // Guard rail: status may only move along an allowed transition.
        $allowedNext = self::TRANSITIONS[$meeting->status] ?? self::STATUSES;
        if (!in_array($validated['status'], $allowedNext, true)) {
            return back()->withInput()->withErrors([
                'status' => "Cannot move a {$meeting->status} meeting to {$validated['status']}.",
            ]);
        }

        // Data-integrity: once a roster (and possibly billed invites/attendance) exists,
        // the audience can't be re-pointed from under it. Lock scope/class/section.
        if ($meeting->invitations()->exists()) {
            $audienceChanged = (string) $validated['scope'] !== (string) $meeting->scope
                || (int) ($validated['school_class_id'] ?? 0) !== (int) ($meeting->school_class_id ?? 0)
                || (int) ($validated['section_id'] ?? 0) !== (int) ($meeting->section_id ?? 0);

            if ($audienceChanged) {
                return back()->withInput()->withErrors([
                    'scope' => 'The roster is already built — scope, class and section are locked. Delete the meeting and recreate it to change the audience.',
                ]);
            }
        }

        $meeting->update($validated);

        return redirect()
            ->route('school.ptm.meetings.show', $meeting)
            ->with('success', 'Meeting updated.');
    }

    public function destroy(PtmMeeting $meeting): RedirectResponse
    {
        $meeting->delete();

        return redirect()
            ->route('school.ptm.meetings.index')
            ->with('success', 'Meeting deleted.');
    }

    /**
     * (Re)build the guardian roster from current enrolment for this meeting's scope.
     * Existing rows are preserved (attendance/remarks kept); only missing students are added.
     */
    public function generateRoster(PtmMeeting $meeting): RedirectResponse
    {
        $added = $this->buildRoster($meeting);

        if ($meeting->status === 'draft' && $meeting->invitations()->exists()) {
            $meeting->update(['status' => 'scheduled']);
        }

        return back()->with('success', $added > 0
            ? "Roster refreshed — {$added} new guardian(s) added."
            : 'Roster already up to date — no new students found.');
    }

    // ----------------------------------------------------------------------

    private function validateMeeting(Request $request, bool $isUpdate = false): array
    {
        $rules = [
            'title'          => ['required', 'string', 'max:255'],
            'description'    => ['nullable', 'string'],
            'scope'          => ['required', Rule::in(['school', 'class', 'section'])],
            'school_class_id' => ['nullable', 'required_if:scope,class,section', $this->schoolScopedExists('school_classes')],
            'section_id'     => ['nullable', 'required_if:scope,section', $this->schoolScopedExists('sections')],
            'meeting_date'   => ['required', 'date'],
            'start_time'     => ['nullable', 'date_format:H:i'],
            'end_time'       => ['nullable', 'date_format:H:i', 'after_or_equal:start_time'],
            'mode'           => ['required', Rule::in(['in_person', 'online', 'hybrid'])],
            'venue'          => ['nullable', 'string', 'max:255'],
            'online_link'    => ['nullable', 'url', 'max:255'],
        ];

        if ($isUpdate) {
            $rules['status'] = ['required', Rule::in(self::STATUSES)];
        }

        $validated = $request->validate($rules);

        // Null out scope-irrelevant FKs so data stays clean.
        if ($validated['scope'] === 'school') {
            $validated['school_class_id'] = null;
            $validated['section_id'] = null;
        } elseif ($validated['scope'] === 'class') {
            $validated['section_id'] = null;
        }

        return $validated;
    }

    private function schoolScopedExists(string $table)
    {
        return Rule::exists($table, 'id')->where('school_id', auth()->user()->school_id);
    }

    private function resolveSessionId(): ?int
    {
        return AcademicContext::getSessionId()
            ?? optional(AcademicSession::where('is_current', true)->first())->id;
    }

    /**
     * Insert ptm_invitations for every enrolled student in scope that isn't
     * already on the roster. Returns the number of rows added.
     */
    private function buildRoster(PtmMeeting $meeting): int
    {
        $sessionId = $meeting->academic_session_id ?? $this->resolveSessionId();

        $enrolment = StudentSession::query()
            ->when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
            ->when($meeting->scope !== 'school' && $meeting->school_class_id,
                fn ($q) => $q->where('school_class_id', $meeting->school_class_id))
            ->when($meeting->scope === 'section' && $meeting->section_id,
                fn ($q) => $q->where('section_id', $meeting->section_id))
            ->pluck('student_id')
            ->unique();

        if ($enrolment->isEmpty()) {
            return 0;
        }

        $existing = $meeting->invitations()->pluck('student_id')->all();
        $newStudentIds = $enrolment->diff($existing);

        if ($newStudentIds->isEmpty()) {
            return 0;
        }

        $students = Student::whereIn('id', $newStudentIds)
            ->get(['id', 'father_phone', 'mother_phone', 'guardian_phone', 'student_phone']);

        $now = now();
        $rows = $students->map(fn (Student $s) => [
            'school_id'         => $meeting->school_id,
            'ptm_meeting_id'    => $meeting->id,
            'student_id'        => $s->id,
            'guardian_phone'    => $s->father_phone ?: ($s->guardian_phone ?: ($s->mother_phone ?: $s->student_phone)),
            'attendance_status' => 'pending',
            'created_at'        => $now,
            'updated_at'        => $now,
        ])->all();

        // Bulk insert; unique(meeting,student) guards against races.
        foreach (array_chunk($rows, 500) as $chunk) {
            PtmInvitation::insertOrIgnore($chunk);
        }

        return count($rows);
    }
}

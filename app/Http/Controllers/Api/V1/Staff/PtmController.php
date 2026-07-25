<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AcademicSession;
use App\Models\PtmFeedback;
use App\Models\PtmFollowup;
use App\Models\PtmInvitation;
use App\Models\PtmMeeting;
use App\Models\PtmRemark;
use App\Models\Staff;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Support\AcademicContext;

class PtmController extends Controller
{
    private function checkModuleEnabled(Request $request)
    {
        $user = $request->user();
        if (!$user->school->isModuleEnabled('ptm')) {
            abort(response()->json([
                'error' => 'module_disabled',
                'message' => 'The PTM (Parent-Teacher Meetings) module is currently disabled for your school.'
            ], 403));
        }
    }

    public function dashboard(Request $request)
    {
        $this->checkModuleEnabled($request);
        $today = Carbon::today();
        
        $totalMeetings = 0;
        $sessionMeetings = 0;
        $upcomingMeetings = 0;
        $completedMeetings = 0;
        $totalInvites = 0;
        $presentInvites = 0;
        $attendancePct = 0;
        $remarkedStudents = 0;
        $remarkPct = 0;
        $openFollowups = 0;
        $feedbackCount = 0;
        $feedbackAvg = null;
        $upcomingList = collect();
        $recentList = collect();

        try {
            $sessionId = AcademicContext::getSessionId()
                ?? optional(AcademicSession::where('is_current', true)->first())->id;

            $sessionMeetingIds = PtmMeeting::when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->pluck('id');

            $totalMeetings = PtmMeeting::count();
            $sessionMeetings = $sessionMeetingIds->count();

            $upcomingMeetings = PtmMeeting::whereDate('meeting_date', '>=', $today)
                ->whereNotIn('status', ['cancelled', 'completed'])
                ->count();

            $completedMeetings = PtmMeeting::where('status', 'completed')->count();

            $inviteQuery = PtmInvitation::when($sessionMeetingIds->isNotEmpty(),
                fn ($q) => $q->whereIn('ptm_meeting_id', $sessionMeetingIds));
            $totalInvites = (clone $inviteQuery)->count();
            $presentInvites = (clone $inviteQuery)->where('attendance_status', 'present')->count();
            $attendancePct = $totalInvites > 0 ? (int) round($presentInvites / $totalInvites * 100) : 0;

            $remarkedStudents = PtmRemark::when($sessionMeetingIds->isNotEmpty(),
                fn ($q) => $q->whereIn('ptm_meeting_id', $sessionMeetingIds))
                ->distinct('student_id')->count('student_id');
            $remarkPct = $totalInvites > 0 ? (int) round(min($remarkedStudents, $totalInvites) / $totalInvites * 100) : 0;

            $openFollowups = PtmFollowup::whereIn('status', ['open', 'in_progress'])->count();

            $feedbackCount = PtmFeedback::when($sessionMeetingIds->isNotEmpty(),
                fn ($q) => $q->whereIn('ptm_meeting_id', $sessionMeetingIds))->count();
            $feedbackAvg = PtmFeedback::when($sessionMeetingIds->isNotEmpty(),
                fn ($q) => $q->whereIn('ptm_meeting_id', $sessionMeetingIds))
                ->whereNotNull('rating')->avg('rating');
            $feedbackAvg = $feedbackAvg ? round((float) $feedbackAvg, 1) : null;

            $upcomingList = PtmMeeting::with(['schoolClass:id,name', 'section:id,name'])
                ->withCount('invitations')
                ->whereDate('meeting_date', '>=', $today)
                ->whereNotIn('status', ['cancelled'])
                ->orderBy('meeting_date')
                ->limit(6)->get()->map(function($m) {
                    return [
                        'id' => $m->id,
                        'title' => $m->title,
                        'date' => $m->meeting_date?->format('d M Y - h:i A'),
                        'scope' => $m->scope,
                        'class' => $m->schoolClass?->name,
                        'section' => $m->section?->name,
                        'status' => $m->status,
                        'invitations_count' => $m->invitations_count,
                    ];
                });

            $recentList = PtmMeeting::with(['schoolClass:id,name', 'section:id,name'])
                ->withCount(['invitations', 'remarks'])
                ->whereDate('meeting_date', '<', $today)
                ->orderByDesc('meeting_date')
                ->limit(6)->get()->map(function($m) {
                    return [
                        'id' => $m->id,
                        'title' => $m->title,
                        'date' => $m->meeting_date?->format('d M Y'),
                        'scope' => $m->scope,
                        'class' => $m->schoolClass?->name,
                        'section' => $m->section?->name,
                        'status' => $m->status,
                        'invitations_count' => $m->invitations_count,
                        'remarks_count' => $m->remarks_count,
                    ];
                });

        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'stats' => [
                'session_meetings' => $sessionMeetings,
                'total_meetings' => $totalMeetings,
                'upcoming_meetings' => $upcomingMeetings,
                'completed_meetings' => $completedMeetings,
                'attendance_pct' => $attendancePct,
                'present_invites' => $presentInvites,
                'total_invites' => $totalInvites,
                'open_followups' => $openFollowups,
                'feedback_avg' => $feedbackAvg,
                'feedback_count' => $feedbackCount,
                'remark_pct' => $remarkPct,
            ],
            'upcoming_list' => $upcomingList,
            'recent_list' => $recentList,
        ]);
    }

    public function reportMeetings(Request $request)
    {
        $this->checkModuleEnabled($request);
        $meetings = $this->accessibleMeetings();
        return response()->json(['meetings' => $meetings]);
    }

    public function reportData(Request $request)
    {
        $this->checkModuleEnabled($request);
        $request->validate(['meeting_id' => 'required|integer']);

        $meeting = PtmMeeting::with(['schoolClass', 'section'])->findOrFail($request->integer('meeting_id'));
        $this->authorizeMeetingAccess($meeting);

        [$rows, $summary] = $this->getReportData($meeting);

        return response()->json([
            'meeting' => [
                'id' => $meeting->id,
                'title' => $meeting->title,
                'date' => $meeting->meeting_date?->format('d M Y'),
                'scope' => $meeting->scope,
                'class' => $meeting->schoolClass?->name,
                'section' => $meeting->section?->name,
            ],
            'summary' => $summary,
            'rows' => $rows,
        ]);
    }

    // --- Helpers from PtmReportController ---

    private function getReportData(PtmMeeting $meeting): array
    {
        $invitations = $this->invitationQuery($meeting)
            ->with(['student:id,first_name,last_name,roll_no,admission_no', 'remark'])
            ->get();

        $studentIds = $invitations->pluck('student_id');
        $feedbacks = PtmFeedback::where('ptm_meeting_id', $meeting->id)
            ->whereIn('student_id', $studentIds)->get()->groupBy('student_id');
        $followups = PtmFollowup::where('ptm_meeting_id', $meeting->id)
            ->whereIn('student_id', $studentIds)->get()->groupBy('student_id');

        $rows = $invitations->map(function ($inv) use ($feedbacks, $followups) {
            $fb = $feedbacks->get($inv->student_id);
            $fu = $followups->get($inv->student_id);

            $latestFeedback = $fb && $fb->isNotEmpty()
                ? $fb->sortByDesc('updated_at')->first()
                : null;

            return [
                'student'     => trim(($inv->student->first_name ?? '') . ' ' . ($inv->student->last_name ?? '')) ?: '—',
                'roll'        => $inv->student->roll_no ?? '—',
                'admission'   => $inv->student->admission_no ?? '—',
                'attendance'  => $inv->attendance_status,
                'rating'      => $inv->remark->overall_rating ?? null,
                'remark'      => $inv->remark
                    ? trim(collect([
                        $inv->remark->performance_remark,
                        $inv->remark->attendance_remark,
                        $inv->remark->behaviour_remark,
                    ])->filter()->implode(' · '))
                    : null,
                'feedback'        => $latestFeedback?->rating,
                'parent_comment'  => $latestFeedback?->comments,
                'followups'       => $fu ? $fu->count() : 0,
                'open_followups'  => $fu ? $fu->whereIn('status', ['open', 'in_progress'])->count() : 0,
            ];
        });

        $invited = $rows->count();
        $present = $rows->where('attendance', 'present')->count();
        $remarked = $rows->whereNotNull('remark')->count();

        $summary = [
            'invited'          => $invited,
            'present'          => $present,
            'absent'           => $rows->where('attendance', 'absent')->count(),
            'attendance_pct'   => $invited > 0 ? (int) round($present / $invited * 100) : 0,
            'remarked'         => $remarked,
            'remark_pct'       => $invited > 0 ? (int) round($remarked / $invited * 100) : 0,
            'feedback_count'   => $rows->whereNotNull('feedback')->count(),
            'followups_total'  => $rows->sum('followups'),
            'followups_open'   => $rows->sum('open_followups'),
        ];

        return [$rows, $summary];
    }

    private function restrictedStaff(): ?Staff
    {
        $user = Auth::user();
        return ($user->user_type === 'teacher' && $user->staff) ? $user->staff : null;
    }

    private function invitationQuery(PtmMeeting $meeting)
    {
        $query = $meeting->invitations();

        if ($staff = $this->restrictedStaff()) {
            $studentIds = \App\Models\StudentSession::query()
                ->when($meeting->academic_session_id, fn ($q) => $q->where('academic_session_id', $meeting->academic_session_id))
                ->whereIn('section_id', $staff->getAllottedSectionIds())
                ->pluck('student_id');
            $query->whereIn('student_id', $studentIds);
        }

        return $query;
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

        return $query->get(['id', 'title', 'meeting_date'])->map(function($m) {
            return [
                'id' => $m->id,
                'title' => $m->title . ' (' . ($m->meeting_date?->format('d M Y') ?? '') . ')',
            ];
        });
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

    // --- Record Endpoints ---

    public function recordIndex(Request $request)
    {
        $this->checkModuleEnabled($request);
        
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
        
        return response()->json([
            'meetings' => collect($meetings->items())->map(function($m) {
                $arr = $m->toArray();
                $arr['date'] = $m->meeting_date ? $m->meeting_date->format('d M Y') : '';
                return $arr;
            }),
            'current_page' => $meetings->currentPage(),
            'last_page' => $meetings->lastPage(),
            'total' => $meetings->total(),
        ]);
    }

    public function recordShow(Request $request, PtmMeeting $meeting)
    {
        $this->checkModuleEnabled($request);
        $this->authorizeMeetingAccess($meeting);
        $meeting->load(['schoolClass', 'section']);

        $invitations = $this->invitationQuery($meeting)
            ->with(['student:id,first_name,last_name,roll_no,admission_no', 'remark'])
            ->orderBy('slot_time')
            ->get();

        $user = Auth::user();
        $canAttendance = $user->can('ptm.attendance.manage');
        $canRemark = $user->can('ptm.remark.manage');
        $staffId = optional($this->restrictedStaff())->id;

        return response()->json([
            'meeting' => [
                'id' => $meeting->id,
                'title' => $meeting->title,
                'date' => $meeting->meeting_date?->format('d M Y'),
                'scope' => $meeting->scope,
                'class' => $meeting->schoolClass?->name,
                'section' => $meeting->section?->name,
                'status' => $meeting->status,
            ],
            'invitations' => $invitations,
            'permissions' => [
                'can_attendance' => $canAttendance,
                'can_remark' => $canRemark,
            ],
            'current_staff_id' => $staffId,
        ]);
    }

    public function recordSave(Request $request, PtmMeeting $meeting)
    {
        $this->checkModuleEnabled($request);
        $this->authorizeMeetingAccess($meeting);

        $user = Auth::user();
        $canAttendance = $user->can('ptm.attendance.manage');
        $canRemark = $user->can('ptm.remark.manage');
        $staff = $this->restrictedStaff();

        $rows = (array) $request->input('rows', []);
        $allowedIds = $this->invitationQuery($meeting)->pluck('id', 'id');

        $attendanceSaved = 0;
        $remarksSaved = 0;
        
        $attendanceStatuses = ['pending', 'present', 'absent', 'rescheduled'];

        DB::transaction(function () use ($rows, $allowedIds, $meeting, $canAttendance, $canRemark, $staff, &$attendanceSaved, &$remarksSaved, $attendanceStatuses) {
            foreach ($rows as $invitationId => $data) {
                if (!isset($allowedIds[$invitationId])) {
                    continue;
                }
                $invitation = PtmInvitation::where('ptm_meeting_id', $meeting->id)->find($invitationId);
                if (!$invitation) {
                    continue;
                }

                if ($canAttendance && isset($data['attendance_status']) && in_array($data['attendance_status'], $attendanceStatuses, true)) {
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

        return response()->json([
            'message' => "Saved {$attendanceSaved} attendance update(s) and {$remarksSaved} remark(s).",
            'attendance_saved' => $attendanceSaved,
            'remarks_saved' => $remarksSaved,
        ]);
    }

    private function saveRemark(PtmMeeting $meeting, PtmInvitation $invitation, array $data, ?Staff $staff): bool
    {
        $remark = PtmRemark::where('ptm_invitation_id', $invitation->id)->first();

        if ($remark && $staff && (int) $remark->staff_id !== (int) $staff->id) {
            return false;
        }

        if ($remark) {
            // Only update fields that were actually provided in the request
            if (array_key_exists('performance_remark', $data)) $remark->performance_remark = $data['performance_remark'];
            if (array_key_exists('attendance_remark', $data)) $remark->attendance_remark = $data['attendance_remark'];
            if (array_key_exists('behaviour_remark', $data)) $remark->behaviour_remark = $data['behaviour_remark'];
            if (array_key_exists('overall_rating', $data)) $remark->overall_rating = $this->normaliseRating($data['overall_rating']);
            if (array_key_exists('visible_to_parent', $data)) $remark->visible_to_parent = !empty($data['visible_to_parent']);
            
            $remark->save();
            return true;
        }

        $payload = [
            'performance_remark' => $data['performance_remark'] ?? null,
            'attendance_remark'  => $data['attendance_remark'] ?? null,
            'behaviour_remark'   => $data['behaviour_remark'] ?? null,
            'overall_rating'     => $this->normaliseRating($data['overall_rating'] ?? null),
            'visible_to_parent'  => !empty($data['visible_to_parent']),
        ];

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
}

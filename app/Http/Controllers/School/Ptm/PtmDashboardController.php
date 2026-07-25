<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Ptm;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\PtmFeedback;
use App\Models\PtmFollowup;
use App\Models\PtmInvitation;
use App\Models\PtmMeeting;
use App\Models\PtmRemark;
use App\Support\AcademicContext;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PtmDashboardController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today();

        // Graceful-degradation defaults.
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
        $statusBreakdown = collect();
        $upcomingList = collect();
        $recentList = collect();

        try {
            $sessionId = AcademicContext::getSessionId()
                ?? optional(AcademicSession::where('is_current', true)->first())->id;

            $sessionMeetingIds = PtmMeeting::when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->pluck('id');

            $totalMeetings = PtmMeeting::count();
            $sessionMeetings = $sessionMeetingIds->count();

            $upcomingMeetings = PtmMeeting::when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->whereDate('meeting_date', '>=', $today)
                ->whereNotIn('status', ['cancelled', 'completed'])
                ->count();

            $completedMeetings = PtmMeeting::when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->where('status', 'completed')->count();

            // Attendance across this session's meetings.
            $inviteQuery = PtmInvitation::when($sessionMeetingIds->isNotEmpty(),
                fn ($q) => $q->whereIn('ptm_meeting_id', $sessionMeetingIds));
            $totalInvites = (clone $inviteQuery)->count();
            $presentInvites = (clone $inviteQuery)->where('attendance_status', 'present')->count();
            $attendancePct = $totalInvites > 0 ? (int) round($presentInvites / $totalInvites * 100) : 0;

            // Remark completion: distinct students remarked vs invited (this session).
            $remarkedStudents = PtmRemark::when($sessionMeetingIds->isNotEmpty(),
                fn ($q) => $q->whereIn('ptm_meeting_id', $sessionMeetingIds))
                ->distinct('student_id')->count('student_id');
            $remarkPct = $totalInvites > 0 ? (int) round(min($remarkedStudents, $totalInvites) / $totalInvites * 100) : 0;

            $openFollowups = PtmFollowup::when($sessionId, fn ($q) => $q->whereIn('ptm_meeting_id', $sessionMeetingIds))
                ->whereIn('status', ['open', 'in_progress'])->count();

            $feedbackCount = PtmFeedback::when($sessionMeetingIds->isNotEmpty(),
                fn ($q) => $q->whereIn('ptm_meeting_id', $sessionMeetingIds))->count();
            $feedbackAvg = PtmFeedback::when($sessionMeetingIds->isNotEmpty(),
                fn ($q) => $q->whereIn('ptm_meeting_id', $sessionMeetingIds))
                ->whereNotNull('rating')->avg('rating');
            $feedbackAvg = $feedbackAvg ? round((float) $feedbackAvg, 1) : null;

            $statusBreakdown = PtmMeeting::when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')->pluck('total', 'status');

            $upcomingList = PtmMeeting::when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->with(['schoolClass', 'section'])
                ->withCount('invitations')
                ->whereDate('meeting_date', '>=', $today)
                ->whereNotIn('status', ['cancelled'])
                ->orderBy('meeting_date')
                ->limit(6)->get();

            $recentList = PtmMeeting::when($sessionId, fn ($q) => $q->where('academic_session_id', $sessionId))
                ->with(['schoolClass', 'section'])
                ->withCount(['invitations', 'remarks'])
                ->whereDate('meeting_date', '<', $today)
                ->orderByDesc('meeting_date')
                ->limit(6)->get();
        } catch (\Throwable $e) {
            report($e);
        }

        return view('school.ptm.dashboard', compact(
            'totalMeetings', 'sessionMeetings', 'upcomingMeetings', 'completedMeetings',
            'totalInvites', 'presentInvites', 'attendancePct', 'remarkedStudents', 'remarkPct',
            'openFollowups', 'feedbackCount', 'feedbackAvg', 'statusBreakdown',
            'upcomingList', 'recentList'
        ));
    }

    public function guide(): View
    {
        return view('school.ptm.guide');
    }
}

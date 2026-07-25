<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Ptm;

use App\Http\Controllers\Controller;
use App\Models\PtmFeedback;
use App\Models\PtmFollowup;
use App\Models\PtmMeeting;
use App\Models\Staff;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Class-wise + student-wise PTM reporting for a chosen meeting, with PDF export.
 * Teachers are scoped to meetings/students within their allotment.
 */
class PtmReportController extends Controller
{
    public function index(Request $request): View
    {
        $meetings = $this->accessibleMeetings();

        $meeting = null;
        $rows = collect();
        $summary = [];

        if ($request->filled('meeting_id')) {
            $meeting = PtmMeeting::with(['schoolClass', 'section'])->findOrFail($request->integer('meeting_id'));
            $this->authorizeMeetingAccess($meeting);
            [$rows, $summary] = $this->reportData($meeting);
        }

        return view('school.ptm.reports.index', compact('meetings', 'meeting', 'rows', 'summary'));
    }

    public function pdf(Request $request)
    {
        $meeting = PtmMeeting::with(['schoolClass', 'section'])->findOrFail($request->integer('meeting_id'));
        $this->authorizeMeetingAccess($meeting);

        [$rows, $summary] = $this->reportData($meeting);
        $school = $meeting->school;

        $pdf = Pdf::loadView('school.ptm.reports.pdf', compact('meeting', 'rows', 'summary', 'school'))
            ->setPaper('a4', 'portrait');

        $name = 'PTM_Report_' . str()->slug($meeting->title) . '_' . $meeting->meeting_date?->format('Ymd') . '.pdf';

        return $pdf->download($name);
    }

    // ------------------------------------------------------------------

    /** @return array{0:\Illuminate\Support\Collection,1:array<string,mixed>} */
    private function reportData(PtmMeeting $meeting): array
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

            // Use the most recently updated feedback row (not average) so re-submissions are reflected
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
}

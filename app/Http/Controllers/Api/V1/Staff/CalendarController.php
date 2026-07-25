<?php

namespace App\Http\Controllers\Api\V1\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Event;
use App\Models\ExamSchedule;
use App\Models\Homework;
use App\Models\LeaveRequest;
use Illuminate\Support\Facades\Auth;

class CalendarController extends Controller
{
    use \App\Http\Controllers\Api\V1\Concerns\ScopesToCurrentSession;

    public function index(Request $request)
    {
        $user = Auth::user();
        $school = $user->school;

        // ✅ 1. THE FIX: Only check for a school association initially.
        // A school admin won't have a staff profile, and that's okay.
        if (!$school) {
            return response()->json(['message' => 'User is not associated with a school.'], 403);
        }

        // Get the staff profile. This can be null for the admin.
        $staff = $user->staff; 
        
        // Check user roles
        $is_admin = $user->hasRole('school_admin');
        $is_teacher = $user->hasRole('teacher');

        // ✅ 2. A safety check to ensure only authorized roles can proceed.
        if (!$is_admin && !$is_teacher) {
            return response()->json(['message' => 'Unauthorized role for this resource.'], 403);
        }


        $allEvents = [];

        // Calendar shows the CURRENT academic session only (dated rows via
        // window; exam schedules via the exam's session FK).
        $window = $this->currentSessionWindow();
        $sessionId = $this->currentSessionId();

        // --- EVENTS FOR EVERYONE (ADMINS & TEACHERS) ---

        // 1. Get General Events & Holidays
        $generalEvents = Event::where('school_id', $school->id)
            ->when($window, fn ($q) => $q->whereBetween('start_date', $window))
            ->get();
        foreach ($generalEvents as $event) {
            $allEvents[] = [
                'id' => 'event_' . $event->id,
                'title' => $event->title,
                'start' => $event->start_date->toDateString(),
                'end' => $event->end_date->toDateString(),
                'color' => $event->type === 'holiday' ? '#dc3545' : '#007bff',
                'type' => 'event'
            ];
        }

        // 2. Get All Exam Schedules
        $examSchedules = ExamSchedule::where('school_id', $school->id)
            ->when($sessionId, fn ($q) => $q->whereIn(
                'exam_id',
                \App\Models\Exam::where('academic_session_id', $sessionId)->select('id')
            ))
            ->with('subject')->get();
        foreach ($examSchedules as $schedule) {
            $allEvents[] = [
                'id' => 'exam_' . $schedule->id,
                'title' => 'Exam: ' . ($schedule->subject->name ?? 'N/A'),
                'start' => $schedule->exam_date . ' ' . $schedule->start_time,
                'end' => $schedule->exam_date . ' ' . $schedule->end_time,
                'color' => '#ffc107',
                'type' => 'exam'
            ];
        }

        // --- ROLE-SPECIFIC EVENTS ---

        // Show Approved Leave for Admins
        if ($is_admin) {
            $approvedLeaves = LeaveRequest::where('school_id', $school->id)
                ->when($window, fn ($q) => $q->whereBetween('start_date', $window))
                ->where('status', 'approved')
                ->with('staff.user')
                ->get();

            foreach ($approvedLeaves as $leave) {
                if ($leave->staff && $leave->staff->user) { // Ensure staff and user exist
                    $allEvents[] = [
                        'id' => 'leave_' . $leave->id,
                        'title' => $leave->staff->user->name . ' on Leave',
                        'start' => $leave->start_date->toDateString(),
                        'end' => $leave->end_date->toDateString(),
                        'color' => '#6c757d',
                        'type' => 'leave'
                    ];
                }
            }
        }

        // ✅ 3. THE FIX: Ensure we only run this for teachers who also have a staff profile.
        if ($is_teacher && $staff) {
            // Get Homework Due Dates created BY THIS teacher
            $homeworks = Homework::where('staff_id', $staff->id)
                ->when($window, fn ($q) => $q->whereBetween('due_date', $window))
                ->with('subject')
                ->get();
            
            foreach ($homeworks as $hw) {
                $allEvents[] = [
                    'id' => 'homework_' . $hw->id,
                    'title' => 'Due: ' . ($hw->subject->name ?? 'N/A') . ' Homework',
                    'start' => $hw->due_date->toDateString(),
                    'end' => $hw->due_date->toDateString(),
                    'color' => '#28a745',
                    'type' => 'homework'
                ];
            }
        }

        return response()->json($allEvents);
    }
}
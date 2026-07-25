<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Event; 
use App\Models\Notice;
use App\Models\Student;
use App\Models\StudentAttendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $studentId = Session::get('active_student_id');

        $student = Student::with(['currentSession.schoolClass', 'currentSession.section'])
            ->withSum('studentFees as total_due', 'due_amount')
            ->findOrFail($studentId);

        // Guard: If the student is not enrolled in the current academic session,
        // return the dashboard with safe defaults instead of crashing.
        if (!$student->currentSession) {
            return view('parent.dashboard', [
                'student' => $student,
                'attendance' => null,
                'notices' => collect(),
                'calendarEventsJson' => '[]',
                'noCurrentSession' => true,
            ]);
        }

        $attendance = StudentAttendance::where('student_id', $studentId)
            ->whereDate('attendance_date', Carbon::today())
            ->first();

        // --- FETCH NOTICES ---
        $studentClassId = $student->currentSession->school_class_id;
        $notices = Notice::where(function($query) use ($studentClassId) {
                $query->where('recipient_type', 'all')
                      ->orWhere('recipient_type', 'parents');
            })->orWhere(function($query) use ($studentClassId) {
                $query->where('recipient_type', 'class')
                      ->where('noticable_id', $studentClassId);
            })
            ->latest()
            ->take(3)
            ->get();

        // Fetch all notices for the calendar (last 3 months)
        $calendarNotices = Notice::where(function($query) use ($studentClassId) {
                $query->where('recipient_type', 'all')
                      ->orWhere('recipient_type', 'parents');
            })->orWhere(function($query) use ($studentClassId) {
                $query->where('recipient_type', 'class')
                      ->where('noticable_id', $studentClassId);
            })
            ->where('published_at', '>=', Carbon::now()->subMonths(3))
            ->get();


        // --- FETCH EVENTS & HOLIDAYS ---
        $events = Event::where(function($query) use ($studentClassId) {
                $query->whereNull('eventable_id');
            })->orWhere(function($query) use ($studentClassId) {
                $query->where('eventable_type', \App\Models\SchoolClass::class)
                      ->where('eventable_id', $studentClassId);
            })->get();


        // --- FETCH ATTENDANCE HISTORY (Last 60 days) ---
        $attendanceHistory = StudentAttendance::where('student_id', $studentId)
            ->where('attendance_date', '>=', Carbon::now()->subDays(60))
            ->get();


        // --- FORMAT EVERYTHING FOR FULLCALENDAR ---
        $calendarData = collect();

        // 1. Process Events
        foreach ($events as $event) {
            $isHoliday = $event->type === 'holiday';
            $calendarData->push([
                'title' => $event->title,
                'start' => $event->start_date->format('Y-m-d'),
                'end' => $event->end_date->addDay()->format('Y-m-d'),
                'backgroundColor' => $isHoliday ? '#fecdd3' : '#dbeafe', 
                'borderColor' => $isHoliday ? '#f43f5e' : '#3b82f6',
                'textColor' => $isHoliday ? '#881337' : '#1e3a8a',
                'extendedProps' => [
                    'type' => 'event',
                    'icon' => $isHoliday ? 'fas fa-umbrella-beach' : 'fas fa-calendar-alt',
                    'description' => $event->description ?? 'No details provided.',
                    'badgeClass' => $isHoliday ? 'badge badge-danger' : 'badge badge-primary'
                ]
            ]);
        }

        // 2. Process Notices
        foreach ($calendarNotices as $notice) {
            $published = Carbon::parse($notice->published_at);
            $calendarData->push([
                'title' => 'Notice: ' . $notice->title,
                'start' => $published->format('Y-m-d'),
                // 'allDay' => true,
                'backgroundColor' => '#f3e8ff', // light purple
                'borderColor' => '#a855f7',
                'textColor' => '#581c87',
                'extendedProps' => [
                    'type' => 'notice',
                    'icon' => 'fas fa-bullhorn',
                    'description' => strip_tags($notice->content),
                    'badgeClass' => 'badge bg-purple'
                ]
            ]);
        }

        // 3. Process Attendance
        foreach ($attendanceHistory as $att) {
            $status = strtolower($att->status);
            $bgColor = '#e2e8f0'; $borderColor = '#94a3b8'; $textColor = '#1e293b'; $icon = 'fas fa-question';
            switch ($status) {
                case 'present':
                    $bgColor = '#d1fae5'; $borderColor = '#10b981'; $textColor = '#065f46'; $icon = 'fas fa-check-circle';
                    break;
                case 'absent':
                    $bgColor = '#ffe4e6'; $borderColor = '#f43f5e'; $textColor = '#9f1239'; $icon = 'fas fa-times-circle';
                    break;
                case 'late':
                    $bgColor = '#fef3c7'; $borderColor = '#f59e0b'; $textColor = '#92400e'; $icon = 'fas fa-clock';
                    break;
                case 'half-day':
                    $bgColor = '#e0e7ff'; $borderColor = '#6366f1'; $textColor = '#3730a3'; $icon = 'fas fa-adjust';
                    break;
            }

            $remarks = $att->remarks ? "Remarks: {$att->remarks}" : "Recorded via {$att->method}";

            $calendarData->push([
                'title' => ucfirst($att->status),
                'start' => $att->attendance_date->format('Y-m-d'),
                'backgroundColor' => $bgColor,
                'borderColor' => $borderColor,
                'textColor' => $textColor,
                'extendedProps' => [
                    'type' => 'attendance',
                    'icon' => $icon,
                    'status' => $status,
                    'description' => $remarks,
                ]
            ]);
        }

        $calendarEventsJson = $calendarData->toJson();

        // --- PASS TO VIEW ---
        return view('parent.dashboard', compact('student', 'attendance', 'notices', 'calendarEventsJson'));
    }
}
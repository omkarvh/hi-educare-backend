<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Carbon\Carbon;

class CalendarController extends Controller
{
    public function index(Request $request)
    {
        $studentId = Session::get('active_student_id');
        $student = Student::with('currentSession')->findOrFail($studentId);
        $studentClassId = $student->currentSession->school_class_id ?? null;

        // Fetch all events and holidays for the student's class and global
        $eventsQuery = Event::where(function($query) use ($studentClassId) {
            $query->whereNull('eventable_id')
                  ->orWhere(function($q) use ($studentClassId) {
                      $q->where('eventable_type', \App\Models\SchoolClass::class)
                        ->where('eventable_id', $studentClassId);
                  });
        })->orderBy('start_date', 'asc');

        $events = $eventsQuery->get();

        // Group by month for Yearly view (Y-m)
        $eventsByMonth = $events->groupBy(function($event) {
            return $event->start_date->format('F Y'); // e.g. "April 2026"
        });

        return view('parent.calendar.index', compact('events', 'eventsByMonth', 'student'));
    }
}

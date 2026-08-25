<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\PeriodSet;
use App\Models\Student;
use App\Models\TimeSlot;
use App\Models\Timetable;
use App\Support\Timetable\Days;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class TimetableController extends Controller
{
    /**
     * Display the class timetable for the active student.
     */
    public function index()
    {
        $studentId = Session::get('active_student_id');
        $student = Student::with('currentSession.section')->findOrFail($studentId);

        // Guard: If the student is not enrolled in the current academic session
        if (!$student->currentSession) {
            return view('parent.timetable.index', [
                'student' => $student,
                'timeSlots' => collect(),
                'days' => Days::all(),
                'timetable' => [],
                'noCurrentSession' => true,
            ]);
        }

        $section = $student->currentSession->section;
        $sessionId = $student->currentSession->academic_session_id;
        $timetable = [];

        // Grid rows = the periods of this student's shift (their class's period set),
        // so a morning-shift student sees morning periods, not the whole school's.
        $timeSlots = $section
            ? PeriodSet::slotQueryForSection($section)->get()
            : TimeSlot::orderBy('sort_order')->orderBy('start_time')->get();
        $days = Days::all();

        if ($section) {
            // The electives this specific student is enrolled in this session — used to pick
            // their subject out of a parallel elective block.
            $studentElectiveIds = $student->electiveSubjects()
                ->wherePivot('academic_session_id', $sessionId)
                ->pluck('subjects.id')
                ->all();

            // Fetch all timetable entries for the student's section (current session) and eager load relationships
            $timetableEntries = Timetable::where('section_id', $section->id)
                ->when($sessionId, fn($q) => $q->where('academic_session_id', $sessionId))
                ->with(['subject', 'teacher.user', 'timeSlot'])
                ->get()
                ->groupBy(fn($e) => $e->day_of_week . '-' . $e->time_slot_id);

            // Resolve each cell to a single subject for this student (electives → their choice).
            foreach ($timetableEntries as $key => $entries) {
                [$day, $slotId] = explode('-', $key, 2);
                $electives = $entries->whereNotNull('elective_group_name');

                if ($electives->isNotEmpty()) {
                    $chosen = $electives->first(fn($e) => in_array($e->subject_id, $studentElectiveIds));
                    if ($chosen) {
                        $timetable[$day][$slotId] = [
                            'subject' => optional($chosen->subject)->name ?? 'Elective',
                            'teacher' => optional(optional($chosen->teacher)->user)->name ?? '—',
                        ];
                    } else {
                        // Student hasn't picked an elective yet — show the group as a placeholder.
                        $timetable[$day][$slotId] = [
                            'subject' => 'Elective: ' . ($electives->first()->elective_group_name ?: 'Group'),
                            'teacher' => 'Not selected',
                        ];
                    }
                } else {
                    $entry = $entries->first();
                    $timetable[$day][$slotId] = [
                        'subject' => optional($entry->subject)->name ?? '',
                        'teacher' => optional(optional($entry->teacher)->user)->name ?? '',
                    ];
                }
            }
        }

        return view('parent.timetable.index', compact('student', 'timeSlots', 'days', 'timetable'));
    }
}
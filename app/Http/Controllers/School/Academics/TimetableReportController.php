<?php

namespace App\Http\Controllers\School\Academics;

use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Models\Staff;
use App\Models\TimeSlot;
use App\Models\Timetable;
use App\Support\Timetable\Days;
use App\Traits\HandlesPdfAssets;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Spatie\Browsershot\Browsershot;

/**
 * Read-only operational views for the timetable: per-teacher schedules, school-wide
 * workload, the "find a free teacher" finder, and printable / PDF exports.
 */
class TimetableReportController extends Controller
{
    use HandlesPdfAssets;

    private function currentSessionId(): ?int
    {
        return optional(Auth::user()->school)->currentSession()?->id;
    }

    private function teachingSlots()
    {
        return TimeSlot::teaching()->orderBy('sort_order')->orderBy('start_time')->get();
    }

    /** All teacher-type staff for the school. */
    private function teacherList()
    {
        return Staff::whereHas('user', fn($q) => $q->where('user_type', 'teacher'))
            ->with('user')
            ->get()
            ->sortBy(fn($s) => optional($s->user)->name)
            ->values();
    }

    /**
     * Build a teacher's weekly grid keyed "day-slotId" => array of period entries
     * (usually one; can be several if they teach parallel electives).
     */
    private function teacherGrid(int $staffId, int $sessionId)
    {
        return Timetable::where('staff_id', $staffId)
            ->where('academic_session_id', $sessionId)
            ->with(['subject', 'section.schoolClass', 'timeSlot'])
            ->get()
            ->groupBy(fn($e) => $e->day_of_week . '-' . $e->time_slot_id);
    }

    /**
     * Teacher schedule + school-wide workload + free-teacher finder.
     */
    public function teachers(Request $request)
    {
        $sessionId = $this->currentSessionId();
        $teachers = $this->teacherList();
        $timeSlots = $this->teachingSlots();
        $days = Days::all();

        // Periods/week per teacher (workload), keyed by staff id.
        $workload = collect();
        if ($sessionId) {
            $workload = Timetable::where('academic_session_id', $sessionId)
                ->selectRaw('staff_id, COUNT(*) as periods')
                ->groupBy('staff_id')
                ->pluck('periods', 'staff_id');
        }

        $selectedTeacher = null;
        $grid = collect();
        if ($request->filled('staff_id') && $sessionId) {
            $selectedTeacher = Staff::with('user')->findOrFail($request->staff_id);
            $grid = $this->teacherGrid((int) $selectedTeacher->id, $sessionId);
        }

        return view('school.academics.timetable.teachers', compact(
            'teachers',
            'timeSlots',
            'days',
            'workload',
            'selectedTeacher',
            'grid',
            'sessionId'
        ));
    }

    /**
     * AJAX: teachers with no class at the given day + period (overlapping time),
     * each with their current weekly load. Used by the finder on the teacher page.
     */
    public function freeTeachers(Request $request)
    {
        $data = $request->validate([
            'day' => 'required|string',
            'time_slot_id' => 'required|integer',
        ]);

        $sessionId = $this->currentSessionId();
        $slot = TimeSlot::find($data['time_slot_id']);
        if (!$sessionId || !$slot || !Days::isValid($data['day'])) {
            return response()->json(['free' => []]);
        }

        // Slots overlapping the chosen period in wall-clock time.
        $overlapSlotIds = TimeSlot::where('start_time', '<', $slot->end_time)
            ->where('end_time', '>', $slot->start_time)
            ->pluck('id')->all();

        $busyStaffIds = Timetable::where('academic_session_id', $sessionId)
            ->where('day_of_week', $data['day'])
            ->whereIn('time_slot_id', $overlapSlotIds)
            ->pluck('staff_id')
            ->unique()
            ->all();

        $workload = Timetable::where('academic_session_id', $sessionId)
            ->selectRaw('staff_id, COUNT(*) as periods')
            ->groupBy('staff_id')
            ->pluck('periods', 'staff_id');

        $free = $this->teacherList()
            ->reject(fn($t) => in_array($t->id, $busyStaffIds))
            ->map(fn($t) => [
                'id' => $t->id,
                'name' => optional($t->user)->name ?? 'Teacher',
                'load' => (int) ($workload[$t->id] ?? 0),
            ])
            ->values();

        return response()->json(['free' => $free]);
    }

    // ===================== Exports =====================

    /** Printable / PDF class timetable for one section. */
    public function printClass(Request $request)
    {
        $request->validate(['section_id' => 'required|exists:sections,id']);
        $sessionId = $this->currentSessionId();
        $section = Section::with('schoolClass')->findOrFail($request->section_id);

        $timeSlots = $this->teachingSlots();
        $breaks = TimeSlot::where('type', 'break')->orderBy('sort_order')->orderBy('start_time')->get();
        $days = Days::all();
        $grid = Timetable::where('section_id', $section->id)
            ->when($sessionId, fn($q) => $q->where('academic_session_id', $sessionId))
            ->with(['subject', 'teacher.user', 'timeSlot'])
            ->get()
            ->groupBy(fn($e) => $e->day_of_week . '-' . $e->time_slot_id);

        $title = $section->schoolClass->name . ' - Section ' . $section->name;
        $view = view('school.academics.timetable.print.class', compact('section', 'timeSlots', 'days', 'grid', 'title'));

        return $this->output($request, $view->render(), 'Timetable - ' . $title, true);
    }

    /** Printable / PDF timetable for one teacher. */
    public function printTeacher(Request $request)
    {
        $request->validate(['staff_id' => 'required|exists:staff,id']);
        $sessionId = $this->currentSessionId();
        $teacher = Staff::with('user')->findOrFail($request->staff_id);

        $timeSlots = $this->teachingSlots();
        $days = Days::all();
        $grid = $sessionId ? $this->teacherGrid((int) $teacher->id, $sessionId) : collect();

        $title = optional($teacher->user)->name ?? 'Teacher';
        $view = view('school.academics.timetable.print.teacher', compact('teacher', 'timeSlots', 'days', 'grid', 'title'));

        return $this->output($request, $view->render(), 'Teacher Timetable - ' . $title, true);
    }

    /** Printable / PDF school-wide master grid (every section). */
    public function master(Request $request)
    {
        $sessionId = $this->currentSessionId();
        $timeSlots = $this->teachingSlots();
        $days = Days::all();

        $sections = Section::with('schoolClass')
            ->get()
            ->sortBy(fn($s) => [optional($s->schoolClass)->name, $s->name])
            ->values();

        $entries = $sessionId
            ? Timetable::where('academic_session_id', $sessionId)
                ->with(['subject', 'teacher.user', 'timeSlot'])
                ->get()
                ->groupBy('section_id')
                ->map(fn($rows) => $rows->groupBy(fn($e) => $e->day_of_week . '-' . $e->time_slot_id))
            : collect();

        $view = view('school.academics.timetable.print.master', compact('sections', 'timeSlots', 'days', 'entries'));

        return $this->output($request, $view->render(), 'Master Timetable', true);
    }

    /**
     * Render printable HTML as a browser page (default) or a PDF download when
     * ?format=pdf — Browsershot first, DomPDF fallback (mirrors MarkSheetController).
     */
    private function output(Request $request, string $html, string $filename, bool $landscape)
    {
        if ($request->get('format') !== 'pdf') {
            return response($html);
        }

        $safeName = preg_replace('/[^A-Za-z0-9\- ]/', '', $filename) . '.pdf';

        try {
            $renderer = Browsershot::html($html);
            $this->configureBrowsershot($renderer);
            if ($landscape) {
                $renderer->landscape();
            }
            return response($renderer->pdf())
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="' . $safeName . '"');
        } catch (\Throwable $e) {
            Log::warning('Timetable Browsershot failed, falling back to DomPDF: ' . $e->getMessage());
            $pdf = Pdf::loadHTML($html)->setPaper('a4', $landscape ? 'landscape' : 'portrait');
            return $pdf->download($safeName);
        }
    }
}
